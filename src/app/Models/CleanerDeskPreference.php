<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'desk_id', 'height_mm'])]
class CleanerDeskPreference extends Model
{
    protected function casts(): array
    {
        return ['height_mm' => 'integer'];
    }
}
