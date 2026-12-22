<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Blogs extends Model
{
    protected $table = 'blogs';

    protected $guarded = ['id'];

    public function getImageUrlAttribute(): ?string
    {
        return upload_url($this->banner);
    }
}
