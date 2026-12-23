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

    /** Kategorinin görseli yoksa ilk ürününün fotoğrafı kullanılır. */
    public function getImageUrlAttribute(): ?string
    {
        return $this->photo ? upload_url($this->photo) : $this->products()->first()?->image_url;
    }

    /** İçinde satışta ürün olan kategoriler. */
    public static function listed()
    {
        return static::with('subCategories')->withCount(['products' => fn ($q) => $q->whereNotNull('price_id')])->whereHas('products')->orderBy('rating')->orderBy('id')->get();
    }
}
