<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['asset_id', 'menu', 'filename', 'original_name', 'sort_order'])]
class AssetImage extends Model
{
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
