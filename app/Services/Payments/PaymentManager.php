<?php

namespace App\Services\Payments;

use InvalidArgumentException;

class PaymentManager
{
    public const GATEWAYS = [
        'iyzico' => IyzicoGateway::class,
        'bank' => BankTransferGateway::class,
        'cod' => CashOnDeliveryGateway::class,
        'marketplace' => MarketplaceGateway::class,
    ];

    public function get(string $key): PaymentGateway
    {
        if (! isset(self::GATEWAYS[$key])) {
            throw new InvalidArgumentException("Bilinmeyen ödeme yöntemi: $key");
        }

        return app(self::GATEWAYS[$key]);
    }

    /** @return array<string,PaymentGateway> */
    public function available(float $total): array
    {
        return array_filter(
            array_map(fn ($class) => app($class), self::GATEWAYS),
            fn (PaymentGateway $gateway) => $gateway->available($total),
        );
    }

    public static function label(?string $key): string
    {
        return isset(self::GATEWAYS[$key]) ? app(self::GATEWAYS[$key])->title() : '-';
    }
}
