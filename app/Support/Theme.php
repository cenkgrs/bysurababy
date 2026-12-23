<?php

namespace App\Support;

class Theme
{
    /** Panelde seçilen renkleri CSS değişkenlerine çevirir. */
    public static function css(): string
    {
        $css = '';

        foreach (['primary', 'secondary', 'accent', 'dark'] as $name) {
            $color = setting('color_'.$name);

            if (! preg_match('/^#[0-9a-f]{6}$/i', (string) $color)) {
                $color = config("store.groups.gorunum.sections.Renkler.color_$name.default");
            }

            $css .= "--$name:$color;--on-$name:".self::textOn($color).';';
        }

        return ":root{{$css}}";
    }

    /** Zemin rengi üzerinde okunur kalacak yazı rengi. */
    public static function textOn(string $hex): string
    {
        [$r, $g, $b] = array_map(function ($c) {
            $c = hexdec($c) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) > 0.55 ? '#1c1c1c' : '#ffffff';
    }
}
