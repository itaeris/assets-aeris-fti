<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'asset_id', 'vendor', 'started_on', 'estimated_done_on', 'warranty_covered', 'cost',
    'status', 'completed_on', 'paid_on', 'notes', 'previous_placement', 'previous_status',
])]
class Repair extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'estimated_done_on' => 'date',
            'completed_on' => 'date',
            'paid_on' => 'date',
            'warranty_covered' => 'boolean',
            'cost' => 'integer',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class)->withTrashed();
    }
}
