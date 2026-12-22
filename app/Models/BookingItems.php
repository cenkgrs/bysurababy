<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingItems extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['unit_price' => 'float', 'total_price' => 'float', 'total_earning' => 'float', 'quantity' => 'integer'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Bookings::class, 'request_id', 'request_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'product_id');
    }

    /** Ürün sonradan silinse bile siparişte adı görünür. */
    public function getNameAttribute(): string
    {
        return $this->product_name ?: ($this->product?->name ?? 'Ürün');
    }

    public function getImageUrlAttribute(): string
    {
        return $this->product?->image_url ?? asset('images/placeholder.svg');
    }

    public function getReturnableAttribute(): int
    {
        return $this->quantity - $this->refunded_quantity;
    }
}
