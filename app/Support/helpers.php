<?php

use App\Support\Settings;

if (! function_exists('setting')) {
    /** Mağaza ayarını okur. Tanımlar config/store.php içindedir. */
    function setting(string $key, $default = null)
    {
        return app(Settings::class)->get($key, $default);
    }
}

if (! function_exists('money')) {
    /** 1234.5 => 1.234,50 */
    function money($amount): string
    {
        return number_format((float) $amount, 2, ',', '.');
    }
}

if (! function_exists('upload_url')) {
    function upload_url(?string $path): ?string
    {
        return $path ? asset('uploads/'.$path) : null;
    }
}
