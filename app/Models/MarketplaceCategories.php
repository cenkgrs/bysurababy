<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Mağaza kategorisinin pazaryerindeki karşılığı.
 * rules: pazaryeri özelliği => ['source' => color|size|gender|brand|fixed|none, 'value' => sabit değer, 'map' => [bizdeki değer => karşılığı]]
 */
class MarketplaceCategories extends Model
{
    protected $table = 'marketplace_categories';

    protected $guarded = ['id'];

    protected $casts = ['rules' => 'array'];
}
