<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['part_id', 'menu', 'filename', 'original_name', 'sort_order'])]
class PartImage extends Model
{
    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }
}
