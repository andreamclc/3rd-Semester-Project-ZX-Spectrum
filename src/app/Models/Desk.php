<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
#[Fillable([
    'name',
    'current_height',
    'target_height',
    'min_height',
    'max_height',
    'last_seen_at',
    'api_token',
])]
#[Hidden(['api_token'])]
class Desk extends Model
{
     protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }
}
