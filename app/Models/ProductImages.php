<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImages extends Model
{
    protected $table = 'product_images';

    protected $guarded = ['id'];

    public function getImageUrlAttribute(): string
    {
        return upload_url($this->photo);
    }
}
