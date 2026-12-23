<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Employee;
use App\Models\Handover;
use App\Models\Part;
use App\Models\PartInstallation;
use App\Models\Rental;
use App\Models\Repair;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionReminder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OperationsService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ExchangeRateService $exchangeRates,
    ) {}

    public function overview(): array
    {
        $this->inventory->flush();
        $this->sendDueReminders();
        $this->purgeExpiredTrash();

        $inUse = Asset::query()->where('placement', 'assigned')->count();
        $stock = Asset::query()->where('placement', 'stock')->count();
        $partStock = (int) Part::query()->sum('quantity');
        $subscriptions = Subscription::query()->where('status', '!=', 'discontinued')->count();
        $repairs = Repair::query()->whereIn('status', ['in_progress', 'unrepairable'])->count();

        $partsByCategory = Part::query()
            ->selectRaw('category, sum(quantity) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['name' => $row->category, 'quantity' => (int) $row->total])
            ->all();

        $devicesByDivision = Asset::query()
            ->selectRaw('department, count(*) as total')
            ->whereIn('placement', ['assigned', 'rented'])
            ->groupBy('department')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['name' => $row->department, 'count' => (int) $row->total])
            ->all();

        $rate = $this->usdRate();
        $softwareByDivision = Subscription::query()
            ->with('payments')
            ->where('status', '!=', 'discontinued')
            ->get()
            ->groupBy('department')
            ->map(fn ($rows, $department) => [
                'name' => $department,
                'monthly' => $rows->sum(fn (Subscription $subscription) => $subscription->monthlyCostInIdr($rate)),
                'yearly' => $rows->sum(fn (Subscription $subscription) => $subscription->yearlyCostInIdr($rate)),
            ])
            ->sortByDesc('yearly')
            ->values()
            ->all();

        return [
            'kpis' => [
                'in_use' => $inUse,
                'stock' => $stock,
                'part_stock' => $partStock,
                'subscriptions' => $subscriptions,
                'repairs' => $repairs,
            ],
            'devices_by_division' => $devicesByDivision,
            'parts_by_category' => $partsByCategory,
            'software_by_division' => $softwareByDivision,
            'reminders' => SubscriptionReminder::query()
                ->with('subscription:id,name,next_due_on,status,decision')
                ->latest('sent_at')
                ->limit(8)
                ->get()
                ->map(fn (SubscriptionReminder $reminder) => [
                    'id' => $reminder->id,
                    'days_before' => $reminder->days_before,
                    'due_on' => $reminder->due_on?->toDateString(),
                    'subscription' => $reminder->subscription?->name,
                ])
                ->all(),
        ];
    }

    private function usdRate(): float
    {
        if (! Subscription::query()->where('currency', 'USD')->exists()) {
            return 0.0;
        }

        try {
            return $this->exchangeRates->usdToIdr()['rate'];
        } catch (\Throwable) {
            return 0.0;
        }
    }

    public function findOrCreateEmployee(string $name, string $department): Employee
    {
        return Employee::query()->firstOrCreate(
            ['name' => $name, 'department' => $department],
            ['is_active' => true],
        );
    }

    public function assignHardware(Asset $asset, array $data): Asset
    {
        return DB::transaction(function () use ($asset, $data) {
            $employee = $this->findOrCreateEmployee($data['assigned_to'], $data['department']);

            $inRepair = $asset->placement === 'repair';

            $asset->update([
                'assigned_to' => $employee->name,
                'employee_id' => $employee->id,
                'department' => $data['department'],
                'location' => $data['location'] ?? $asset->location,
                'status' => $inRepair ? $asset->status : 'Dipakai',
                'placement' => $inRepair ? 'repair' : 'assigned',
                'condition' => $data['condition'] ?? $asset->condition,
                'processor' => $data['processor'] ?? $asset->processor,
                'ram' => $data['ram'] ?? $asset->ram,
                'storage' => $data['storage'] ?? $asset->storage,
                'specs' => Asset::specSummary($data, $asset->specs),
                'barcode' => $data['barcode'] ?? $asset->barcode ?? $asset->code,
            ]);

            $this->record($asset, 'assign', "Diserahkan ke {$employee->name} ({$employee->department})");
            app(MediaStorage::class)->syncAssetMenu($asset->load('images'));
            $this->inventory->flush();

            return $asset->fresh();
        });
    }

    public function updateBarcode(Asset $asset, string $barcode): Asset
    {
        $asset->update(['barcode' => $barcode]);
        $this->record($asset, 'edit', "Barcode diperbarui menjadi {$barcode}");
        $this->inventory->flush();

        return $asset->fresh();
    }

    public function installPart(array $data): PartInstallation
    {
        return DB::transaction(function () use ($data) {
            $part = null;
            $quantity = (int) $data['quantity'];

            if (! empty($data['part_id'])) {
                $part = Part::query()->lockForUpdate()->findOrFail($data['part_id']);

                if ($part->quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok part tidak mencukupi.',
                    ]);
                }

                $part->decrement('quantity', $quantity);
            }

            $installation = PartInstallation::query()->create($data);
            $asset = Asset::query()->find($data['asset_id']);
            if ($asset) {
                $this->record($asset, 'edit', $part ? "Part {$part->name} dipasang" : 'Pemasangan dicatat');
            }

            $this->inventory->flush();

            return $installation->load(['part', 'asset']);
        });
    }

    public function deleteInstallation(PartInstallation $installation): void
    {
        DB::transaction(function () use ($installation) {
            $part = Part::withTrashed()->lockForUpdate()->find($installation->part_id);
            if ($part) {
                $part->increment('quantity', $installation->quantity);
            }

            $installation->delete();
            $this->inventory->flush();
        });
    }

    public function startRepair(array $data): Repair
    {
        return DB::transaction(function () use ($data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);

            if (in_array($asset->placement, ['repair'], true)) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Perangkat ini sudah dalam perbaikan.',
                ]);
            }

            $warranty = $asset->isUnderWarranty();

            $repair = Repair::query()->create([
                ...$data,
                'warranty_covered' => $warranty,
                'cost' => $warranty ? 0 : (int) ($data['cost'] ?? 0),
                'status' => $data['status'] ?? 'in_progress',
                'previous_placement' => $asset->placement,
                'previous_status' => $asset->status,
            ]);

            $asset->update([
                'placement' => 'repair',
                'status' => ($data['status'] ?? 'in_progress') === 'unrepairable' ? 'Rusak' : 'Perbaikan',
            ]);

            $this->record($asset, 'repair', "Dikirim ke {$repair->vendor} untuk perbaikan");
            $this->inventory->flush();

            return $repair->load('asset');
        });
    }

    public function completeRepair(Repair $repair, array $data): Repair
    {
        return DB::transaction(function () use ($repair, $data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($repair->asset_id);
            $cost = $repair->warranty_covered ? 0 : (int) ($data['cost'] ?? $repair->cost);

            $repair->update([
                'status' => 'completed',
                'completed_on' => $data['completed_on'],
                'paid_on' => $data['paid_on'] ?? null,
                'cost' => $cost,
                'notes' => $data['notes'] ?? $repair->notes,
            ]);

            $placement = $repair->previous_placement === 'assigned' ? 'assigned' : 'stock';
            $asset->update([
                'placement' => $placement,
                'status' => $placement === 'assigned' ? 'Dipakai' : 'Tersedia',
                'condition' => $data['condition'] ?? $asset->condition,
                'last_maintenance' => $data['completed_on'],
            ]);

            $this->record($asset, 'maintenance', 'Perbaikan selesai');
            $this->inventory->flush();

            return $repair->fresh('asset');
        });
    }

    public function startRental(array $data): Rental
    {
        return DB::transaction(function () use ($data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);

            if ($asset->placement !== 'stock') {
                throw ValidationException::withMessages([
                    'asset_id' => 'Laptop ini tidak tersedia di Stock Laptop.',
                ]);
            }

            $employee = $this->findOrCreateEmployee($data['borrower'], $data['department']);

            $rental = Rental::query()->create([
                ...$data,
                'employee_id' => $employee->id,
                'condition_out' => $asset->condition,
                'status' => 'active',
            ]);

            $asset->update([
                'placement' => 'rented',
                'status' => 'Dipakai',
                'assigned_to' => $employee->name,
                'employee_id' => $employee->id,
                'department' => $employee->department,
            ]);

            $this->record($asset, 'assign', "Dipinjam sementara oleh {$employee->name}");
            $this->inventory->flush();

            return $rental->load('asset');
        });
    }

    public function returnRental(Rental $rental, array $data): Rental
    {
        return DB::transaction(function () use ($rental, $data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($rental->asset_id);

            $rental->update([
                'returned_on' => $data['returned_on'],
                'condition_in' => $data['condition_in'],
                'notes' => $data['notes'] ?? $rental->notes,
                'status' => 'returned',
            ]);

            $asset->update([
                'placement' => 'stock',
                'status' => 'Tersedia',
                'condition' => $data['condition_in'],
                'assigned_to' => null,
                'employee_id' => null,
                'location' => 'Warehouse',
            ]);

            $this->record($asset, 'return', 'Dikembalikan ke Stock Laptop');
            $this->inventory->flush();

            return $rental->fresh('asset');
        });
    }

    public function receiveHandover(array $data): Handover
    {
        return DB::transaction(function () use ($data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);
            $employee = $asset->employee ?? $this->findOrCreateEmployee($data['employee_name'], $data['department']);

            $handover = Handover::query()->create([
                ...$data,
                'employee_id' => $employee->id,
                'account_deactivated' => false,
                'returned_to_stock' => false,
            ]);

            $asset->update([
                'placement' => 'handover',
                'status' => 'Tersedia',
                'assigned_to' => null,
                'employee_id' => null,
            ]);

            $this->record($asset, 'return', "Diterima dari {$data['employee_name']}");

            if ($data['reason'] === 'resign') {
                $this->deactivateEmployee($employee, $handover);
            }

            $this->inventory->flush();

            return $handover->fresh('asset');
        });
    }

    public function returnHandoverToStock(Handover $handover): Handover
    {
        return DB::transaction(function () use ($handover) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($handover->asset_id);

            $asset->update([
                'placement' => 'stock',
                'status' => 'Tersedia',
                'assigned_to' => null,
                'employee_id' => null,
                'location' => 'Warehouse',
            ]);

            $handover->update(['returned_to_stock' => true]);
            $this->record($asset, 'return', 'Dimasukkan kembali ke Stock Laptop');
            $this->inventory->flush();

            return $handover->fresh('asset');
        });
    }

    public function recordInitialPayment(Subscription $subscription): SubscriptionPayment
    {
        return $subscription->payments()->create([
            'paid_on' => $subscription->started_on,
            'amount' => $subscription->amount,
            'currency' => $subscription->currency ?? 'IDR',
            'payment_method' => $subscription->payment_method,
            'period_start' => $subscription->started_on,
            'period_end' => $subscription->next_due_on,
            'notes' => 'Pembayaran otomatis saat langganan dibuat',
        ]);
    }

    public function recordPayment(Subscription $subscription, array $data): SubscriptionPayment
    {
        unset($data['invoice']);

        $payment = $subscription->payments()->create([
            ...$data,
            'currency' => $data['currency'] ?? $subscription->currency ?? 'IDR',
            'payment_method' => $data['payment_method'] ?? $subscription->payment_method,
        ]);

        if ($subscription->status !== 'discontinued') {
            $next = $subscription->billing_cycle === 'yearly'
                ? $subscription->next_due_on->copy()->addYear()
                : $subscription->next_due_on->copy()->addMonth();
            $subscription->update([
                'next_due_on' => $next->toDateString(),
                'decision' => 'renew',
                'amount' => $subscription->isVariable() ? $payment->amount : $subscription->amount,
                'currency' => $subscription->isVariable() ? ($payment->currency ?? $subscription->currency) : $subscription->currency,
            ]);
        }

        $this->inventory->flush();

        return $payment;
    }

    public function decideSubscription(Subscription $subscription, string $decision): Subscription
    {
        $subscription->update([
            'decision' => $decision,
            'status' => $decision === 'stop' ? 'pending_stop' : 'active',
        ]);

        $this->inventory->flush();

        return $subscription->fresh();
    }

    public function discontinueSubscription(Subscription $subscription): Subscription
    {
        $subscription->update([
            'status' => 'discontinued',
            'decision' => 'stop',
        ]);

        $this->inventory->flush();

        return $subscription->fresh();
    }

    public function reactivateSubscription(Subscription $subscription): Subscription
    {
        $subscription->update([
            'status' => 'active',
            'decision' => 'renew',
        ]);

        $this->inventory->flush();

        return $subscription->fresh();
    }

    public function sendDueReminders(): int
    {
        $sent = 0;

        Subscription::query()
            ->where('status', '!=', 'discontinued')
            ->whereNotNull('next_due_on')
            ->each(function (Subscription $subscription) use (&$sent) {
                $days = (int) today()->diffInDays($subscription->next_due_on, false);
                $needed = [];

                if ($days <= 30 && $days >= 0) {
                    $needed[] = 30;
                }

                if ($subscription->decision === 'stop' || $subscription->status === 'pending_stop') {
                    if ($days <= 14 && $days >= 0) {
                        $needed[] = 14;
                    }
                    if ($days <= 7 && $days >= 0) {
                        $needed[] = 7;
                    }
                }

                foreach ($needed as $daysBefore) {
                    $reminder = SubscriptionReminder::query()->firstOrCreate(
                        [
                            'subscription_id' => $subscription->id,
                            'days_before' => $daysBefore,
                            'due_on' => $subscription->next_due_on->toDateString(),
                        ],
                        ['sent_at' => now()],
                    );

                    if ($reminder->wasRecentlyCreated) {
                        $sent++;
                        Log::info('Pengingat langganan', [
                            'subscription' => $subscription->name,
                            'days_before' => $daysBefore,
                            'due_on' => $subscription->next_due_on->toDateString(),
                        ]);
                    }
                }
            });

        return $sent;
    }

    public function trash(): array
    {
        $this->purgeExpiredTrash();
        $cutoff = now()->subDays(30);

        $items = collect()
            ->merge($this->trashedRows(Asset::class, 'hardware', fn (Asset $asset) => $asset->name.' · '.$asset->code, $cutoff))
            ->merge($this->trashedRows(Part::class, 'part', fn (Part $part) => $part->name.' · '.$part->code, $cutoff))
            ->merge($this->trashedRows(PartInstallation::class, 'part_history', fn (PartInstallation $row) => 'Pemasangan #'.$row->id, $cutoff))
            ->merge($this->trashedRows(Subscription::class, 'subscription', fn (Subscription $row) => $row->name, $cutoff))
            ->merge($this->trashedRows(Repair::class, 'repair', fn (Repair $row) => 'Perbaikan #'.$row->id, $cutoff))
            ->merge($this->trashedRows(Handover::class, 'handover', fn (Handover $row) => $row->employee_name, $cutoff))
            ->merge($this->trashedRows(Rental::class, 'rental', fn (Rental $row) => $row->borrower, $cutoff));

        return $items->sortByDesc('deleted_at')->values()->all();
    }

    public function restoreTrash(string $type, int $id): void
    {
        $model = $this->trashModel($type)::onlyTrashed()->findOrFail($id);
        $model->restore();

        if ($model instanceof PartInstallation) {
            $part = Part::withTrashed()->find($model->part_id);
            if ($part) {
                $part->decrement('quantity', min($part->quantity, $model->quantity));
            }
        }

        $this->inventory->flush();
    }

    public function purgeExpiredTrash(): int
    {
        $cutoff = now()->subDays(30);
        $purged = 0;

        foreach ([Asset::class, Part::class, PartInstallation::class, Subscription::class, Repair::class, Handover::class, Rental::class] as $class) {
            $purged += $class::onlyTrashed()->where('deleted_at', '<', $cutoff)->forceDelete();
        }

        return $purged;
    }

    public function nextPartCode(): string
    {
        $last = Part::withTrashed()->orderByDesc('id')->value('code');
        $number = $last ? ((int) substr($last, 4)) + 1 : 1;

        return sprintf('PRT-%04d', $number);
    }

    private function deactivateEmployee(Employee $employee, Handover $handover): void
    {
        $employee->update([
            'is_active' => false,
            'deactivated_at' => now(),
        ]);

        $handover->update(['account_deactivated' => true]);

        Asset::query()
            ->where('employee_id', $employee->id)
            ->where('id', '!=', $handover->asset_id)
            ->each(function (Asset $asset) use ($employee) {
                Handover::query()->create([
                    'asset_id' => $asset->id,
                    'employee_id' => $employee->id,
                    'employee_name' => $employee->name,
                    'department' => $employee->department,
                    'reason' => 'resign',
                    'received_on' => today()->toDateString(),
                    'notes' => 'Dikembalikan otomatis karena resign',
                    'account_deactivated' => true,
                    'returned_to_stock' => false,
                ]);

                $asset->update([
                    'placement' => 'handover',
                    'status' => 'Tersedia',
                    'assigned_to' => null,
                    'employee_id' => null,
                ]);
            });
    }

    private function record(Asset $asset, string $type, string $text): void
    {
        $asset->activities()->create([
            'type' => $type,
            'text' => $text,
            'occurred_on' => today()->toDateString(),
        ]);
    }

    /**
     * @param  class-string  $class
     * @return list<array<string, mixed>>
     */
    private function trashedRows(string $class, string $type, callable $label, $cutoff): array
    {
        return $class::onlyTrashed()
            ->where('deleted_at', '>=', $cutoff)
            ->latest('deleted_at')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'type' => $type,
                'label' => $label($row),
                'deleted_at' => $row->deleted_at?->toIso8601String(),
                'expires_at' => $row->deleted_at?->copy()->addDays(30)->toDateString(),
            ])
            ->all();
    }

    /**
     * @return class-string
     */
    private function trashModel(string $type): string
    {
        return match ($type) {
            'hardware', 'stock' => Asset::class,
            'part' => Part::class,
            'part_history' => PartInstallation::class,
            'subscription' => Subscription::class,
            'repair' => Repair::class,
            'handover' => Handover::class,
            'rental' => Rental::class,
            default => throw ValidationException::withMessages(['type' => 'Jenis data tidak dikenali.']),
        };
    }
}
