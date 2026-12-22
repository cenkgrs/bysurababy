<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnItems extends Model
{
    protected $table = 'return_items';

    protected $guarded = ['id'];

    public $timestamps = false;

    public function item(): BelongsTo
    {
        return $this->belongsTo(BookingItems::class, 'booking_item_id');
    }
}
