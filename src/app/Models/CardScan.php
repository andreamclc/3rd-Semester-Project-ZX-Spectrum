<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'card_id', 
    'desk_id',
    'play_session_id', 
    'uid', 
    'was_recognized', 
    'scanned_at',
    'action']
)]
class CardScan extends Model
{
    public $timestamps = false; // only scanned_at

    protected function casts(): array
    {
        return [
            'was_recognized' => 'boolean',
            'scanned_at' => 'datetime',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function desk(): BelongsTo
    {
        return $this->belongsTo(Desk::class);
    }
}
