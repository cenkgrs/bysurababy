<?php

namespace App\Services\Payments;

use App\Models\Bookings;

/**
 * Yeni bir ödeme sağlayıcısı eklemek için bu arayüzü uygulayıp PaymentManager::GATEWAYS listesine ekleyin,
 * anahtar alanlarını config/store.php içindeki "odeme" grubuna yazın.
 */
interface PaymentGateway
{
    public function key(): string;

    public function title(): string;

    public function description(): string;

    /** Bilgileri girilmiş, açık ve bu tutar için kullanılabilir mi? */
    public function available(float $total): bool;

    public function fee(): float;

    /** Ödeme site dışında, anında tamamlanıyorsa true (sipariş ödeme gelene kadar onaylanmaz). */
    public function online(): bool;

    /**
     * Ödemeyi başlatır; müşterinin yönlendirileceği adresi, yönlendirme gerekmiyorsa null döner.
     *
     * @throws PaymentException
     */
    public function start(Bookings $booking): ?string;

    /**
     * Parayı iade eder.
     *
     * @param  array<int|string,int>  $lines  sipariş kalemi kimliği => adet; kargo ve hizmet bedeli için 'cargo' => 1
     * @param  float  $amount  satırların sipariş üzerindeki toplamı
     */
    public function refund(Bookings $booking, array $lines, float $amount): RefundResult;
}
