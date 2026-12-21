<?php

namespace App\Models;

use App\Support\AssetCatalog;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Fillable([
    'code', 'barcode', 'name', 'category', 'brand', 'specs', 'serial', 'status', 'placement', 'condition',
    'department', 'assigned_to', 'employee_id', 'location', 'purchase_date', 'price',
    'warranty_end', 'last_maintenance',
])]
class Asset extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'warranty_end' => 'date',
            'last_maintenance' => 'date',
            'price' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AssetActivity::class)->orderByDesc('occurred_on')->orderByDesc('id');
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function nextMaintenance(): ?Carbon
    {
        return $this->last_maintenance?->copy()->addDays(AssetCatalog::maintenanceInterval($this->category));
    }

    public function signedDays(?Carbon $date): ?int
    {
        return $date ? (int) round(today()->diffInDays($date, false)) : null;
    }

    public function isUnderWarranty(): bool
    {
        return $this->warranty_end !== null && $this->warranty_end->gte(today());
    }
}
