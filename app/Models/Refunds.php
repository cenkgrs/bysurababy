<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Refunds extends Model
{
    protected $table = 'refunds';

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'float', 'lines' => 'array'];
}
