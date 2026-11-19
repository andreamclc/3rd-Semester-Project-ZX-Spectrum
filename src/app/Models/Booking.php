<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
#[Fillable(['desk_id', 'user_id', 'starts_at', 'ends_at', 'status'])]
class Booking extends Model
{
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }
}
