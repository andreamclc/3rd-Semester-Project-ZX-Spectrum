<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
    public function desk(): BelongsTo
    {
        return $this->belongsTo(Desk::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function playSession(): BelongsTo
    {
        return $this->belongsTo(PlaySession::class);
    }
}
