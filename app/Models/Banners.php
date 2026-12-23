<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banners extends Model
{
    protected $table = 'banners';

    protected $guarded = ['id'];

    protected $casts = ['status' => 'boolean'];

    /** Ana sayfadaki sırasıyla banner alanları. */
    public const SLOTS = ['index' => 'Üst banner (kaydırmalı)', 'double' => 'İkili banner', 'triple' => 'Üçlü banner', 'middle' => 'Geniş banner'];

    public const SIZES = ['index' => '1920x700', 'double' => '1000x560', 'triple' => '800x800', 'middle' => '1920x400'];

    /** Başlık, alt yazı ve düğmenin görselin üstünde nasıl görüneceği. */
    public const TEXT_STYLES = ['none' => 'Gösterme (yazı görselin içinde)', 'dark' => 'Koyu yazı', 'light' => 'Beyaz yazı'];

    public static function active(string $slot)
    {
        return static::where('slug', $slot)->where('status', 1)->orderBy('sort')->orderBy('id')->get();
    }

    public function getHasTextAttribute(): bool
    {
        return $this->text_style !== 'none' && ($this->title || $this->subtitle || $this->button);
    }

    public function getImageUrlAttribute(): string
    {
        return upload_url($this->photo);
    }
}
