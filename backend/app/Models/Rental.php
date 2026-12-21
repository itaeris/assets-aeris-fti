<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'asset_id', 'employee_id', 'borrower', 'department', 'rented_on', 'due_on',
    'returned_on', 'condition_out', 'condition_in', 'notes', 'status',
])]
class Rental extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'rented_on' => 'date',
            'due_on' => 'date',
            'returned_on' => 'date',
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
