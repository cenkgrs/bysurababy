<?php

namespace App\Services\Cargo\Drivers;

use App\Services\Cargo\CargoDriver;
use App\Services\Cargo\CargoException;
use App\Services\Cargo\Movement;
use App\Services\Cargo\Tracking;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/** DHL eCommerce (MNG Kargo) REST servisi: Identity ile oturum, Standard Query ile takip. */
class Mng extends CargoDriver
{
    private const URL = 'https://api.mngkargo.com.tr/mngapi/api';

    private const STATES = [1 => 'created', 2 => 'transit', 3 => 'transit', 4 => 'delivery', 5 => 'delivered', 6 => 'failed', 7 => 'returned', 8 => 'failed'];

    public function track(array $references, Carbon $shippedAt): ?Tracking
    {
        foreach ($references as $reference) {
            // Rakamdan oluşan numara firmanın gönderi numarası, diğerleri mağazanın referansıdır.
            $suffix = ctype_digit($reference) ? 'ByShipmentId' : '';
            $path = rawurlencode(mb_strtoupper($reference));
            $status = $this->get("/standardqueryapi/getshipmentstatus$suffix/$path");
            $status = array_is_list($status) ? ($status[0] ?? null) : $status;

            if (empty($status['shipmentStatusCode'])) {
                continue;
            }

            $movements = [];
            foreach (array_filter($this->get("/standardqueryapi/trackshipment$suffix/$path"), 'is_array') as $row) {
                $text = str_replace('_', ' ', (string) ($row['eventStatus'] ?? ''));
                $movements[] = new Movement($text, $this->date($row['eventDateTime2'] ?? $row['eventDateTime'] ?? null), $row['location'] ?? null, self::guess($text));
            }

            return new Tracking(self::STATES[(int) $status['shipmentStatusCode']] ?? 'transit', (string) ($status['shipmentStatus'] ?? ''), $movements,
                $status['trackingUrl'] ?? null, $this->date($status['deliveryDateTime'] ?? null));
        }

        return null;
    }

    private function get(string $path): array
    {
        $response = $this->send(fn ($http) => $http->withHeaders($this->headers())->withToken($this->token())->acceptJson()->get(self::URL.$path));

        if ($response->status() === 404) {
            return [];
        }
        if ($response->failed()) {
            throw new CargoException('DHL eCommerce sorguyu kabul etmedi (HTTP '.$response->status().').');
        }

        return (array) $response->json();
    }

    private function token(): string
    {
        // Şifre değişince eski oturum kullanılmasın diye anahtar bütün bilgilerden türetilir.
        return Cache::remember('cargo.mng.'.hash('sha256', serialize($this->credentials).config('app.key')), now()->addHours(4), function () {
            $response = $this->send(fn ($http) => $http->withHeaders($this->headers())->acceptJson()->post(self::URL.'/token', [
                'customerNumber' => $this->credential('customer_code'), 'password' => $this->credential('password'), 'identityType' => 1,
            ]));

            return $response->json('jwt') ?: throw new CargoException('DHL eCommerce girişi başarısız (HTTP '.$response->status().'). Bilgileri kontrol edin.');
        });
    }

    private function headers(): array
    {
        return ['X-IBM-Client-Id' => $this->credential('client_id'), 'X-IBM-Client-Secret' => $this->credential('client_secret')];
    }
}
