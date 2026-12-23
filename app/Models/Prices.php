<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prices extends Model
{
    protected $table = 'prices';

    protected $guarded = ['id'];

    protected $casts = ['purchase_price' => 'float', 'sale_price' => 'float', 'list_price' => 'float'];
}
