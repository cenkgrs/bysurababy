<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Products extends Model
{
    protected $table = 'products';

    protected $guarded = ['id'];

    protected $casts = ['stock' => 'integer', 'status' => 'integer'];

    public function price(): BelongsTo
    {
        return $this->belongsTo(Prices::class, 'price_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Categories::class, 'category_id');
    }

    public function sub_category(): BelongsTo
    {
        return $this->belongsTo(SubCategories::class, 'sub_category_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'parent_id');
    }

    /** Renk ve beden seçenekleri; her biri kendi stoğu olan alt üründür. */
    public function colors(): HasMany
    {
        return $this->hasMany(Products::class, 'parent_id')->where('status', 1);
    }

    /** Panelde: pasifler dahil bütün seçenekler. */
    public function variants(): HasMany
    {
        return $this->hasMany(Products::class, 'parent_id')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImages::class, 'product_id')->orderBy('sort')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Reviews::class, 'product_id')->where('st_verified', 1)->latest();
    }

    /** Listelerde gösterilen ürünler: satışta, fiyatlı, ana ürün. */
    public function scopeListed($query)
    {
        return $query->with('price', 'category', 'sub_category', 'colors')
            ->whereNull('parent_id')->where('status', 1)->whereNotNull('price_id');
    }

    public function getImageUrlAttribute(): string
    {
        return $this->photo ? upload_url($this->photo) : asset('images/placeholder.svg');
    }

    /** Kartta gezilen görseller: ana ürün ve farklı fotoğrafı olan her rengin ilk seçeneği. */
    public function getColorPhotosAttribute()
    {
        return collect([$this])
            ->concat($this->colors->sortBy('id')->filter(fn ($variant) => $variant->photo && $variant->photo !== $this->photo))
            ->unique(fn ($variant) => $variant->color ?: $variant->photo)->values();
    }

    /** Ana ürün ve seçeneklerinde görünen farklı renkler. */
    public function getColorKeysAttribute()
    {
        return collect([$this->color])->merge($this->colors->pluck('color'))->filter()->unique()->values();
    }

    public function getSizeTextAttribute(): string
    {
        $sizes = collect([$this->age])->merge($this->colors->pluck('age'))->filter()->unique()->values();

        return $sizes->count() > 3 ? $sizes->first().' - '.$sizes->last() : $sizes->implode(', ');
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock > 0 || $this->colors->contains(fn ($p) => $p->stock > 0);
    }

    public function getVariantTextAttribute(): string
    {
        return collect([config("store.colors.{$this->color}.0", $this->color), $this->age])->filter()->implode(' / ');
    }

    public static function genders(): array
    {
        return ['female' => 'Kadın / Kız', 'male' => 'Erkek', 'unisex' => 'Unisex'];
    }

    public function getGenderTextAttribute(): ?string
    {
        return self::genders()[$this->gender] ?? null;
    }
}
