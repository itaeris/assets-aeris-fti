<?php

namespace App\Models;

use App\Support\AssetCatalog;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'code', 'name', 'category', 'brand', 'serial', 'status', 'condition',
    'department', 'assigned_to', 'location', 'purchase_date', 'price',
    'warranty_end', 'last_maintenance',
])]
class Asset extends Model
{
    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'warranty_end' => 'date',
            'last_maintenance' => 'date',
            'price' => 'integer',
        ];
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AssetActivity::class)->orderByDesc('occurred_on')->orderByDesc('id');
    }

    public function nextMaintenance(): ?Carbon
    {
        return $this->last_maintenance?->copy()->addDays(AssetCatalog::maintenanceInterval($this->category));
    }

    public function signedDays(?Carbon $date): ?int
    {
        return $date ? (int) round(today()->diffInDays($date, false)) : null;
    }
}
