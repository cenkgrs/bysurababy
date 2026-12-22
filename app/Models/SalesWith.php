<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesWith extends Model
{
    protected $table = 'sales_with_data';

    protected $guarded = ['id'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'relative_id');
    }
}
