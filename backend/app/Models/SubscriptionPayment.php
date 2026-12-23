<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['subscription_id', 'currency', 'payment_method', 'paid_on', 'amount', 'period_start', 'period_end', 'notes', 'invoice_path', 'invoice_original_name'])]
class SubscriptionPayment extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'paid_on' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class)->withTrashed();
    }
}
