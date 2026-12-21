<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['subscription_id', 'days_before', 'due_on', 'sent_at'])]
class SubscriptionReminder extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'days_before' => 'integer',
            'due_on' => 'date',
            'sent_at' => 'datetime',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
