<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\ExchangeRateService;
use App\Services\InventoryService;
use App\Services\MediaStorage;
use App\Services\OperationsService;
use App\Support\AppSettings;
use App\Support\OperationsCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Throwable;

class SubscriptionController extends Controller
{
    public function index(Request $request, OperationsService $operations, ExchangeRateService $exchangeRates)
    {
        $operations->sendDueReminders();
        $rate = $this->rate($exchangeRates);

        $view = (string) $request->query('view', 'monthly');
        $subscriptions = Subscription::query()->with('payments')->orderBy('next_due_on')->get();
        $active = $subscriptions->where('status', '!=', 'discontinued');

        $payload = [
            'view' => $view,
            'exchange_rate' => $rate,
            'monthly_cost' => $active->sum(fn (Subscription $row) => $row->monthlyCostInIdr($rate['rate'])),
            'yearly_cost' => $active->sum(fn (Subscription $row) => $row->yearlyCostInIdr($rate['rate'])),
            'data' => $subscriptions->map(fn (Subscription $row) => $this->present($row, $rate['rate']))->values(),
        ];

        if ($view === 'payments') {
            $yearEnd = today()->endOfYear();
            $payload['paid'] = SubscriptionPayment::query()
                ->with('subscription:id,name,status')
                ->whereYear('paid_on', today()->year)
                ->orderByDesc('paid_on')
                ->get();
            $payload['forecast'] = $active
                ->filter(fn (Subscription $row) => $row->next_due_on && $row->next_due_on->lte($yearEnd))
                ->map(fn (Subscription $row) => [
                    'id' => $row->id,
                    'name' => $row->name,
                    'next_due_on' => $row->next_due_on?->toDateString(),
                    'currency' => $row->currency,
                    'amount' => (float) $row->amount,
                    'amount_idr' => $row->amountInIdr($rate['rate']),
                    'department' => $row->department,
                ])
                ->values();
        }

        if ($view === 'renewal') {
            $payload['data'] = $subscriptions
                ->filter(fn (Subscription $row) => $row->status !== 'discontinued' && $row->next_due_on && $row->next_due_on->lte(today()->addDays(30)))
                ->map(fn (Subscription $row) => $this->present($row, $rate['rate']))
                ->values();
        }

        if ($view === 'discontinued') {
            $payload['data'] = $subscriptions->where('status', 'discontinued')->map(fn (Subscription $row) => $this->present($row, $rate['rate']))->values();
        }

        if ($view === 'history') {
            $payload['data'] = SubscriptionPayment::query()
                ->with('subscription:id,name,status,vendor')
                ->orderByDesc('paid_on')
                ->get();
        }

        return response()->json($payload);
    }

    public function show(string $identifier, ExchangeRateService $exchangeRates)
    {
        $subscription = $this->findSubscription($identifier);
        $subscription->load(['payments' => fn ($query) => $query->orderByDesc('paid_on')->orderByDesc('id')]);

        return response()->json([
            ...$this->present($subscription, $this->rate($exchangeRates)['rate']),
            'payments' => $subscription->payments->map(fn (SubscriptionPayment $payment) => $this->presentPayment($payment))->values(),
        ]);
    }

    public function store(Request $request, InventoryService $inventory, ExchangeRateService $exchangeRates, OperationsService $operations)
    {
        $subscription = Subscription::query()->create($this->payload($request));
        $operations->recordInitialPayment($subscription);
        $inventory->flush();

        return response()->json($this->present($subscription, $this->rate($exchangeRates)['rate']), 201);
    }

    public function update(Request $request, Subscription $subscription, InventoryService $inventory, ExchangeRateService $exchangeRates)
    {
        $subscription->update($this->payload($request, $subscription));
        $inventory->flush();

        return response()->json($this->present($subscription->fresh(), $this->rate($exchangeRates)['rate']));
    }

    public function destroy(Subscription $subscription, InventoryService $inventory)
    {
        $subscription->delete();
        $inventory->flush();

        return response()->json(['message' => 'Langganan dipindahkan ke Trash Bin.']);
    }

    public function pay(Request $request, Subscription $subscription, OperationsService $operations, MediaStorage $media)
    {
        $data = $request->validate([
            'paid_on' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', Rule::in(OperationsCatalog::CURRENCIES)],
            'payment_method' => ['required', Rule::in(OperationsCatalog::PAYMENT_METHODS)],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'invoice' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'invoice.mimes' => 'Invoice harus berupa PDF atau gambar.',
            'invoice.max' => 'Ukuran invoice maksimal 10 MB.',
        ]);

        $payment = $operations->recordPayment($subscription, $data);

        if ($request->hasFile('invoice')) {
            $media->storeInvoice($subscription, $payment, $request->file('invoice'));
        }

        return response()->json($this->presentPayment($payment->fresh()), 201);
    }

    public function storeInvoice(Request $request, Subscription $subscription, SubscriptionPayment $payment, MediaStorage $media)
    {
        abort_unless($payment->subscription_id === $subscription->id, 404);

        $data = $request->validate([
            'invoice' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'invoice.required' => 'Pilih file invoice.',
            'invoice.mimes' => 'Invoice harus berupa PDF atau gambar.',
            'invoice.max' => 'Ukuran invoice maksimal 10 MB.',
        ]);

        $media->storeInvoice($subscription, $payment, $data['invoice']);

        return response()->json($this->presentPayment($payment->fresh()));
    }

    public function showInvoice(Subscription $subscription, SubscriptionPayment $payment, MediaStorage $media)
    {
        abort_unless($payment->subscription_id === $subscription->id, 404);

        return $media->invoiceResponse($payment);
    }

    public function destroyInvoice(Subscription $subscription, SubscriptionPayment $payment, MediaStorage $media)
    {
        abort_unless($payment->subscription_id === $subscription->id, 404);
        $media->deleteInvoice($payment);

        return response()->json($this->presentPayment($payment->fresh()));
    }

    public function decide(Request $request, Subscription $subscription, OperationsService $operations, ExchangeRateService $exchangeRates)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['renew', 'stop'])],
        ]);

        return response()->json($this->present(
            $operations->decideSubscription($subscription, $data['decision']),
            $this->rate($exchangeRates)['rate'],
        ));
    }

    public function discontinue(Subscription $subscription, OperationsService $operations, ExchangeRateService $exchangeRates)
    {
        return response()->json($this->present(
            $operations->discontinueSubscription($subscription),
            $this->rate($exchangeRates)['rate'],
        ));
    }

    public function reactivate(Subscription $subscription, OperationsService $operations, ExchangeRateService $exchangeRates)
    {
        return response()->json($this->present(
            $operations->reactivateSubscription($subscription),
            $this->rate($exchangeRates)['rate'],
        ));
    }

    private function validated(Request $request): array
    {
        $website = trim((string) $request->input('website_url', ''));
        if ($website !== '' && ! preg_match('#^https?://#i', $website)) {
            $request->merge(['website_url' => 'https://'.$website]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'vendor' => ['required', 'string', 'max:120'],
            'website_url' => ['required', 'url:http,https', 'max:500'],
            'usage_reason' => ['required', 'string', 'max:500'],
            'department' => ['required', Rule::in(AppSettings::list('departments'))],
            'billing_cycle' => ['required', Rule::in(OperationsCatalog::BILLING_CYCLES)],
            'cost_mode' => ['nullable', Rule::in(OperationsCatalog::COST_MODES)],
            'currency' => ['required', Rule::in(OperationsCatalog::CURRENCIES)],
            'payment_method' => ['required', Rule::in(OperationsCatalog::PAYMENT_METHODS)],
            'amount' => ['required', 'numeric', 'min:0'],
            'started_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request, ?Subscription $subscription = null): array
    {
        $data = $this->validated($request);
        $data['cost_mode'] = $data['cost_mode'] ?? 'fixed';
        $startChanged = $subscription === null
            || $subscription->started_on?->toDateString() !== $data['started_on']
            || $subscription->billing_cycle !== $data['billing_cycle'];

        if ($startChanged) {
            $started = Carbon::parse($data['started_on']);
            $data['next_due_on'] = ($data['billing_cycle'] === 'yearly' ? $started->copy()->addYear() : $started->copy()->addMonth())->toDateString();
        }

        return $data;
    }

    /**
     * @return array{base: string, quote: string, rate: float, updated_at: string|null, source: string}
     */
    private function rate(ExchangeRateService $exchangeRates): array
    {
        try {
            return $exchangeRates->usdToIdr();
        } catch (Throwable) {
            return [
                'base' => 'USD',
                'quote' => 'IDR',
                'rate' => 0.0,
                'updated_at' => null,
                'source' => 'unavailable',
            ];
        }
    }

    private function present(Subscription $subscription, float $usdToIdr): array
    {
        return [
            'id' => $subscription->id,
            'name' => $subscription->name,
            'vendor' => $subscription->vendor,
            'website_url' => $subscription->website_url,
            'usage_reason' => $subscription->usage_reason,
            'department' => $subscription->department,
            'billing_cycle' => $subscription->billing_cycle,
            'cost_mode' => $subscription->cost_mode ?? 'fixed',
            'currency' => $subscription->currency ?? 'IDR',
            'payment_method' => $subscription->payment_method,
            'amount' => $subscription->trackedAmount(),
            'estimated_amount' => (float) $subscription->amount,
            'amount_idr' => $subscription->amountInIdr($usdToIdr),
            'monthly_cost' => $subscription->monthlyCostInIdr($usdToIdr),
            'yearly_cost' => $subscription->yearlyCostInIdr($usdToIdr),
            'started_on' => $subscription->started_on?->toDateString(),
            'next_due_on' => $subscription->next_due_on?->toDateString(),
            'status' => $subscription->status,
            'decision' => $subscription->decision,
            'notes' => $subscription->notes,
            'days_left' => $subscription->next_due_on ? (int) today()->diffInDays($subscription->next_due_on, false) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentPayment(SubscriptionPayment $payment): array
    {
        return [
            'id' => $payment->id,
            'paid_on' => $payment->paid_on?->toDateString(),
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
            'payment_method' => $payment->payment_method,
            'period_start' => $payment->period_start?->toDateString(),
            'period_end' => $payment->period_end?->toDateString(),
            'notes' => $payment->notes,
            'invoice_original_name' => $payment->invoice_original_name,
            'has_invoice' => filled($payment->invoice_path),
        ];
    }

    private function findSubscription(string $identifier): Subscription
    {
        $id = $identifier;
        if (str_contains($identifier, '+')) {
            $id = substr($identifier, strrpos($identifier, '+') + 1);
        }

        abort_unless(ctype_digit($id), 404);

        return Subscription::query()->findOrFail((int) $id);
    }
}
