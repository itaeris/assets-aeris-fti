<?php

namespace App\Models;

use Database\Factories\LarkUserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['open_id', 'name', 'email', 'synced_at'])]
class LarkUser extends Model
{
    /** @use HasFactory<LarkUserFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'synced_at' => 'datetime',
        ];
    }
}
