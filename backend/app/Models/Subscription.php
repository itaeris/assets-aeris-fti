<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'vendor', 'website_url', 'usage_reason', 'department', 'billing_cycle', 'cost_mode', 'currency', 'payment_method', 'amount', 'started_on',
    'next_due_on', 'status', 'decision', 'notes',
])]
class Subscription extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'started_on' => 'date',
            'next_due_on' => 'date',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(SubscriptionReminder::class);
    }

    protected static function booted(): void
    {
        static::forceDeleting(function (Subscription $subscription) {
            $media = app(\App\Services\MediaStorage::class);
            $subscription->payments()->get()->each(fn (SubscriptionPayment $payment) => $media->deleteInvoice($payment));
            $media->deleteSubscriptionDirectory($subscription);
        });
    }

    public function isVariable(): bool
    {
        return ($this->cost_mode ?? 'fixed') === 'variable';
    }

    public function trackedAmount(): float
    {
        if (! $this->isVariable()) {
            return (float) $this->amount;
        }

        $latest = $this->relationLoaded('payments')
            ? $this->payments->sortByDesc(fn (SubscriptionPayment $payment) => $payment->paid_on?->toDateString().'-'.$payment->id)->first()
            : $this->payments()->latest('paid_on')->latest('id')->first();

        return $latest ? (float) $latest->amount : (float) $this->amount;
    }

    public function amountInIdr(float $usdToIdr): int
    {
        $amount = $this->trackedAmount();
        $currency = $this->currency;

        if ($this->isVariable()) {
            $latest = $this->relationLoaded('payments')
                ? $this->payments->sortByDesc(fn (SubscriptionPayment $payment) => $payment->paid_on?->toDateString().'-'.$payment->id)->first()
                : $this->payments()->latest('paid_on')->latest('id')->first();
            $currency = $latest?->currency ?? $this->currency;
        }

        return $currency === 'USD'
            ? (int) round($amount * $usdToIdr)
            : (int) round($amount);
    }

    public function monthlyCostInIdr(float $usdToIdr): int
    {
        $amount = $this->amountInIdr($usdToIdr);

        return $this->billing_cycle === 'yearly'
            ? (int) round($amount / 12)
            : $amount;
    }

    public function yearlyCostInIdr(float $usdToIdr): int
    {
        $amount = $this->amountInIdr($usdToIdr);

        return $this->billing_cycle === 'monthly'
            ? $amount * 12
            : $amount;
    }
}
