<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'barcode', 'name', 'serial', 'category', 'company', 'spec', 'quantity', 'location', 'assigned_to', 'purchase_date', 'notes'])]
class Part extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'purchase_date' => 'date',
        ];
    }

    public function installations(): HasMany
    {
        return $this->hasMany(PartInstallation::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PartImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function printLogs(): MorphMany
    {
        return $this->morphMany(LabelPrint::class, 'printable')->orderByDesc('printed_at')->orderByDesc('id');
    }
}
