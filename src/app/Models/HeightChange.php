<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
#[Fillable([
    'desk_id',
    'user_id',
    'play_session_id',
    'from_mm',
    'to_mm',
    'reason',
])]
class HeightChange extends Model
{

}
