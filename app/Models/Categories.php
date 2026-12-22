<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categories extends Model
{
    protected $table = 'categories';

    protected $guarded = ['id'];

    public function subCategories(): HasMany
    {
        return $this->hasMany(SubCategories::class, 'category_id')->orderBy('rating');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Products::class, 'category_id')->where('status', 1)->whereNull('parent_id');
    }

    /** İçinde satışta ürün olan kategoriler. */
    public static function listed()
    {
        return static::with('subCategories')->whereHas('products')->orderBy('rating')->orderBy('id')->get();
    }
}
