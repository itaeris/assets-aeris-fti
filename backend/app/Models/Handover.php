<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'asset_id', 'employee_id', 'employee_name', 'department', 'reason', 'received_on',
    'notes', 'returned_to_stock', 'account_deactivated',
])]
class Handover extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'received_on' => 'date',
            'returned_to_stock' => 'boolean',
            'account_deactivated' => 'boolean',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class)->withTrashed();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
