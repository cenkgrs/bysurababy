<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderEvents extends Model
{
    protected $table = 'order_events';

    protected $guarded = ['id'];
}
