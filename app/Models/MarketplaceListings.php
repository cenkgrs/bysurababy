<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bir renk/beden seçeneğinin bir pazaryerindeki ilanı. */
class MarketplaceListings extends Model
{
    protected $table = 'marketplace_listings';

    protected $guarded = ['id'];

    protected $casts = [
        'enabled' => 'boolean', 'sent_open' => 'boolean', 'sent_stock' => 'integer', 'sent_price' => 'float', 'sent_list' => 'float',
        'checked_at' => 'datetime', 'retry_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'product_id');
    }

    /** Panelde gösterilen durum: satışta olan ilan bizde kapalıysa "Kapalı" görünür. */
    public function getShownStateAttribute(): string
    {
        return $this->state === 'active' && $this->sent_open === false ? 'closed' : $this->state;
    }
}
