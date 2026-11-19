<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
#[Fillable([
    'user_id',
    'desk_id',
    'booking_id',
    'started_at',
    'ends_at',
    'ended_at',
    'status',
])]
class PlaySession extends Model
{
     protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }
}
