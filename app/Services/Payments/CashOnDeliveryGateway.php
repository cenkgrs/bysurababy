<?php

namespace App\Services\Payments;

use App\Models\Bookings;

class CashOnDeliveryGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'cod';
    }

    public function title(): string
    {
        return 'Kapıda Ödeme';
    }

    public function description(): string
    {
        return $this->fee() > 0
            ? 'Teslimatta ödeyin. Hizmet bedeli: '.money($this->fee()).' ₺'
            : 'Siparişinizi teslim alırken ödeyin.';
    }

    public function available(float $total): bool
    {
        $limit = (float) setting('cod_limit');

        return setting('cod_enabled') && ($limit <= 0 || $total <= $limit);
    }

    public function fee(): float
    {
        return (float) setting('cod_fee');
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
        return new RefundResult('manual', $amount, note: 'Müşterinin hesabına havale ile iade edin.');
    }
}
