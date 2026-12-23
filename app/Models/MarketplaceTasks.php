<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pazaryerinin sırada işlediği ve sonucu sonra sorulan istek. kind: create, prices, open, close */
class MarketplaceTasks extends Model
{
    protected $table = 'marketplace_tasks';

    protected $guarded = ['id'];

    protected $casts = ['listings' => 'array'];
}
