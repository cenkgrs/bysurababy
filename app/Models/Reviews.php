<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reviews extends Model
{
    protected $table = 'reviews';

    protected $guarded = ['id'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'product_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Yorum sahibinin adı "Ayşe K." biçiminde gösterilir. */
    public function getPersonAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->user?->name));
        $first = array_shift($parts);
        $last = end($parts);

        return trim($first.' '.($last ? mb_substr($last, 0, 1).'.' : '')) ?: 'Müşteri';
    }

    public function setState(string $state): void
    {
        $this->update([
            'st_verified' => (int) ($state === 'verified'),
            'st_waiting' => (int) ($state === 'waiting'),
            'st_denied' => (int) ($state === 'denied'),
        ]);
    }
}
