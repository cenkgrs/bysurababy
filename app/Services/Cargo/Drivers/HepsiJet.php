<?php

namespace App\Services\Cargo\Drivers;

use App\Services\Cargo\CargoDriver;
use App\Services\Cargo\CargoException;
use App\Services\Cargo\Movement;
use App\Services\Cargo\Tracking;
use Carbon\Carbon;

/** HepsiJet entegrasyon servisi: önce oturum anahtarı alınır, sonra teslimat numarasıyla sorgulanır. */
class HepsiJet extends CargoDriver
{
    private const URL = 'https://integration.hepsijet.com';

    private const STATES = [
        'NEO' => 'created', 'CREATED' => 'created', 'DELIVERING' => 'delivery', 'OUT_FOR_DELIVERY' => 'delivery', 'DELIVERED' => 'delivered',
        'UNDELIVERED' => 'failed', 'FAILED_ATTEMPT' => 'failed', 'RETURNED' => 'returned', 'CANCELLED' => 'cancelled', 'DELETED' => 'cancelled',
    ];

    private const HEADERS = ['X-Origin' => 'integration', 'X-ClientId' => 'hj-integration', 'X-Client-Id' => 'hj-integration'];

    public function track(array $references, Carbon $shippedAt): ?Tracking
    {
        $login = $this->send(fn ($http) => $http->withHeaders(self::HEADERS)->acceptJson()->post(self::URL.'/auth/token', ['username' => $this->credential('username'), 'password' => $this->credential('password')]));
        $token = $login->json('data.token');

        if (! $token) {
            throw new CargoException('HepsiJet girişi başarısız: '.mb_substr((string) ($login->json('message') ?? 'HTTP '.$login->status()), 0, 150));
        }

        $response = $this->send(fn ($http) => $http->withHeaders(self::HEADERS + ['X-Auth-Token' => $token])->acceptJson()
            ->post(self::URL.'/deliveryTransaction/getDeliveryTracking', ['deliveries' => array_map(fn ($no) => ['customerDeliveryNo' => $no], $references)]));

        if ($response->failed()) {
            throw new CargoException('HepsiJet sorguyu kabul etmedi (HTTP '.$response->status().').');
        }

        foreach ((array) $response->json('data') as $delivery) {
            if (empty($delivery['deliveryStatus'])) {
                continue;
            }

            $movements = [];
            foreach ((array) ($delivery['transactions'] ?? []) as $row) {
                $movements[] = new Movement((string) ($row['transaction'] ?? ''), $this->date($row['transactionDateTime'] ?? null), $row['location'] ?? null, self::STATES[$row['deliveryStatus'] ?? ''] ?? 'transit');
            }

            $tracking = new Tracking(self::STATES[$delivery['deliveryStatus']] ?? 'transit', '', $movements, $delivery['trackingUrl'] ?? null);
            $tracking->deliveredAt = collect($tracking->movements)->firstWhere('state', 'delivered')?->at;

            return $tracking;
        }

        return null;
    }
}
