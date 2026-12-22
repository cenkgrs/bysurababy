<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banners extends Model
{
    protected $table = 'banners';

    protected $guarded = ['id'];

    protected $casts = ['status' => 'boolean'];

    public const SLOTS = ['index' => 'Üst banner (kaydırmalı)', 'middle' => 'Alt banner'];

    public static function active(string $slot)
    {
        return static::where('slug', $slot)->where('status', 1)->orderBy('sort')->orderBy('id')->get();
    }

    public function getImageUrlAttribute(): string
    {
        return upload_url($this->photo);
    }
}
