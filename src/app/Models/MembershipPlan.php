<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MembershipPlan extends Model
{
    protected $fillable = ['slug', 'name', 'price', 'price_unit'];

    protected function casts(): array
    {
        return ['price' => 'integer'];
    }
}
