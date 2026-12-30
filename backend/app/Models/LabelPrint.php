<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['user_id', 'code', 'printed_at'])]
class LabelPrint extends Model
{
    protected function casts(): array
    {
        return [
            'printed_at' => 'datetime',
        ];
    }

    public function printable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array{id: int, code: string, printed_at: string|null, printed_by: string|null}
     */
    public function toLogArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'printed_at' => $this->printed_at?->toIso8601String(),
            'printed_by' => $this->user?->name,
        ];
    }
}
