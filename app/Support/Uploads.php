<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class Uploads
{
    public const RULES = 'image|mimes:jpg,jpeg,png,webp,gif|max:5120';

    /** Dosyayı public/uploads altına tahmin edilemez bir adla koyar ve göreli yolunu döner. */
    public static function store(UploadedFile $file, string $folder): string
    {
        // Uzantı istemcinin verdiği addan değil dosya içeriğinden belirlenir.
        $name = Str::lower(Str::random(20)).'.'.$file->extension();
        $file->move(public_path("uploads/$folder"), $name);

        return "$folder/$name";
    }

    public static function delete(?string $path): void
    {
        // Demo görselleri depoyla birlikte gelir ve başka kayıtlarca paylaşılabilir.
        if ($path && ! str_starts_with($path, 'demo/') && ! str_contains($path, '..')) {
            File::delete(public_path('uploads/'.$path));
        }
    }

    /** Her kaydın kendi dosyası olur ki biri silinince diğeri bozulmasın. */
    public static function copy(?string $path): ?string
    {
        if (! $path || str_starts_with($path, 'demo/') || ! is_file(public_path("uploads/$path"))) {
            return $path;
        }

        $copy = dirname($path).'/'.Str::lower(Str::random(20)).'.'.pathinfo($path, PATHINFO_EXTENSION);
        copy(public_path("uploads/$path"), public_path("uploads/$copy"));

        return $copy;
    }
}
