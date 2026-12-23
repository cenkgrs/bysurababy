<?php

namespace App\Services\Payments;

use App\Models\Bookings;

/** Pazaryerinden gelen siparişler: parayı pazaryeri alır, iadeyi de o yapar. Mağazada seçilemez. */
class MarketplaceGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'marketplace';
    }

    public function title(): string
    {
        return 'Pazaryeri';
    }

    public function description(): string
    {
        return '';
    }

    public function available(float $total): bool
    {
        return false;
    }

    public function fee(): float
    {
        return 0;
    }

    public function online(): bool
    {
        return false;
    }

    public function start(Bookings $booking): ?string
    {
        return null;
    }

    public function refund(Bookings $booking, array $lines, float $amount): RefundResult
    {
        return new RefundResult('done', $amount, note: 'Müşteriye pazaryeri iade eder.');
    }
}
