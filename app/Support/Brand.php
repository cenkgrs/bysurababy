<?php

namespace App\Support;

/** Logo veya simge yüklenmediyse mağaza adının baş harfinden, mağazanın rengiyle üretilir. */
class Brand
{
    public static function initial(): string
    {
        return mb_strtoupper(strtr(mb_substr(trim((string) setting('store_name')), 0, 1), ['i' => 'İ']));
    }

    public static function icon(): string
    {
        if ($icon = upload_url(setting('favicon'))) {
            return $icon;
        }

        $color = setting('color_primary');

        return 'data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="15" fill="'.e($color).'"/>'
            .'<text x="32" y="45" text-anchor="middle" font-family="Nunito,Arial,sans-serif" font-size="38" font-weight="700" fill="'.Theme::textOn($color).'">'.e(self::initial()).'</text></svg>');
    }
}
