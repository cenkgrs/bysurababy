<?php

namespace App\Services\Payments;

use App\Models\Bookings;

class BankTransferGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'bank';
    }

    public function title(): string
    {
        return 'Havale / EFT';
    }

    public function description(): string
    {
        return 'Sipariş sonunda gösterilen hesaba ödeme yapın. Açıklamaya sipariş numaranızı yazın.';
    }

    public function available(float $total): bool
    {
        return setting('bank_enabled') && self::accounts();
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
        return new RefundResult('manual', $amount, note: 'Müşterinin hesabına havale ile iade edin.');
    }

    /** @return string[] */
    public static function accounts(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) setting('bank_accounts')))));
    }
}
