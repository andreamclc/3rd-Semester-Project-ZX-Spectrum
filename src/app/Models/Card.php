<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uid', 'label', 'user_id', 'is_active', 'last_used_at'])]
class Card extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    /* "73 e7-E8:fc" -> "73E7E8FC" (what the reader sends and what we store). */
    public static function normalizeUid(string $raw): string
    {
        return strtoupper(preg_replace('/[^0-9a-fA-F]/', '', $raw));
    }

    /* Always store the uid normalized, whatever format it arrives in. */
    protected function uid(): Attribute
    {
        return Attribute::make(set: fn (string $value) => self::normalizeUid($value));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scans(): HasMany
    {
        return $this->hasMany(CardScan::class);
    }
}
