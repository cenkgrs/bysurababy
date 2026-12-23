<?php

namespace App\Support;

use DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Excel'de adresi verilen görseli indirir. */
class RemoteImage
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    private const TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];

    /** @return string uploads altındaki göreli yol */
    public static function store(string $url, string $folder): string
    {
        for ($hop = 0; $hop < 4; $hop++) {
            $host = (string) parse_url($url, PHP_URL_HOST);
            $scheme = parse_url($url, PHP_URL_SCHEME);
            if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
                throw new DomainException('görsel adresi http(s):// ile başlamalı');
            }

            // Sunucunun iç ağına istek attırılmasın: adres çözülür, yalnızca genel IP'ye ve o IP üzerinden gidilir.
            $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new DomainException('görsel adresine ulaşılamadı');
            }
            $port = parse_url($url, PHP_URL_PORT) ?: ($scheme === 'https' ? 443 : 80);

            try {
                $response = Http::timeout(15)->connectTimeout(5)->withoutRedirecting()->withOptions([
                    'curl' => [CURLOPT_RESOLVE => ["$host:$port:$ip"]],
                    'progress' => fn ($total, $loaded) => $total > self::MAX_BYTES || $loaded > self::MAX_BYTES ? throw new DomainException('görsel 5 MB\'tan büyük') : null,
                ])->get($url);
            } catch (ConnectionException) {
                throw new DomainException('görsel adresine ulaşılamadı');
            }

            if ($response->redirect() && $location = $response->header('Location')) {
                $url = str_starts_with($location, '/') ? "$scheme://$host$location" : $location;

                continue;
            }

            return self::save($response->successful() ? $response->body() : '', $folder);
        }

        throw new DomainException('görsel adresi çok fazla yönlendiriyor');
    }

    private static function save(string $body, string $folder): string
    {
        $info = $body !== '' && strlen($body) <= self::MAX_BYTES ? @getimagesizefromstring($body) : false;
        $extension = self::TYPES[$info[2] ?? 0] ?? null;
        if (! $extension) {
            throw new DomainException('adreste görsel bulunamadı');
        }

        $path = $folder.'/'.Str::lower(Str::random(20)).'.'.$extension;
        if (! is_dir(public_path("uploads/$folder"))) {
            mkdir(public_path("uploads/$folder"), 0755, true);
        }
        file_put_contents(public_path("uploads/$path"), $body);

        return $path;
    }
}
