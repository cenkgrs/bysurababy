<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Anahtar girilmeden denenebilen örnek servisler yalnızca geliştirme bilgisayarında açılır. */
class DemoMode
{
    public static function local(): bool
    {
        // Host başlığı istekten geldiği için tek başına yetmez: site adresi ve bağlanan bilgisayar da yerel olmalı.
        $local = fn (?string $host) => in_array($host, ['localhost', '127.0.0.1'], true) || Str::endsWith((string) $host, ['.test', '.localhost']);

        return $local(parse_url((string) config('app.url'), PHP_URL_HOST)) && $local(request()->getHost())
            && in_array(request()->server('REMOTE_ADDR', '127.0.0.1'), ['127.0.0.1', '::1'], true)
            && ! request()->headers->has('X-Forwarded-For');
    }
}
