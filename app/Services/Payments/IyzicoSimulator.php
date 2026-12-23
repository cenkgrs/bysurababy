<?php

namespace App\Services\Payments;

use App\Models\Bookings;
use App\Support\DemoMode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * iyzico anahtarı girilmeden kart ve 3D adımlarını denemek için: iyzico'nun kullanılan uçlarını aynı biçimde yanıtlar,
 * para hareketi yapmaz. Yalnızca geliştirme bilgisayarında veya .env dosyasında DEMO_PAYMENT=true iken açılır.
 */
class IyzicoSimulator extends IyzicoClient
{
    public const PREFIX = 'deneme-';

    /** Denemenin sonucu => hata. */
    public const RESULTS = ['basarili' => null, 'yetersiz' => 'Kart limiti yetersiz, yetersiz bakiye'];

    /** iyzico'nun yetersiz bakiye için verdiği deneme numarası; yazılınca ödeme reddedilir. */
    public const DECLINED = '4111111111111129';

    public const BRANDS = ['visa' => 'Visa', 'mastercard' => 'Mastercard', 'amex' => 'American Express', 'troy' => 'Troy'];

    public const CODE = '123456';

    public function __construct()
    {
        parent::__construct('deneme', (string) config('app.key'), '');
    }

    public static function allowed(): bool
    {
        if (config('store.demo_payment') !== null) {
            return (bool) config('store.demo_payment');
        }

        return DemoMode::local();
    }

    /** 3D ekranındaki sonucu saklar; ödeme sonucu gerçek iyzico'da olduğu gibi sonradan sorulur. */
    public static function finish(string $token, string $card, int $installment, string $brand = ''): void
    {
        Cache::put($token, ['card' => $card, 'installment' => $installment, 'brand' => $brand], now()->addDay());
    }

    public function post(string $uri, array $data): array
    {
        return match ($uri) {
            '/payment/iyzipos/checkoutform/initialize/auth/ecom' => $this->begin(),
            '/payment/iyzipos/checkoutform/auth/ecom/detail/' => $this->detail($data),
            '/payment/cancel', '/payment/refund' => ['status' => 'success', 'paymentId' => 'DENEME'],
            default => ['status' => 'failure', 'errorMessage' => 'Deneme modunda desteklenmiyor.'],
        };
    }

    private function begin(): array
    {
        $token = self::PREFIX.Str::random(40);

        return ['status' => 'success', 'token' => $token, 'paymentPageUrl' => route('payment.demo', $token)];
    }

    private function detail(array $data): array
    {
        $outcome = Cache::get($data['token']);

        if (! $outcome) {
            return ['status' => 'success', 'paymentStatus' => 'INIT_THREEDS'];
        }

        $error = array_key_exists($outcome['card'], self::RESULTS) ? self::RESULTS[$outcome['card']] : 'Doğrulama iptal edildi.';

        if ($error) {
            return ['status' => 'success', 'paymentStatus' => 'FAILURE', 'errorMessage' => $error];
        }

        $booking = Bookings::with('booking_items')->where('request_id', $data['conversationId'])->firstOrFail();
        $total = (float) $booking->grand_total;
        $items = $booking->booking_items->map(fn ($item) => ['itemId' => (string) $item->id, 'paymentTransactionId' => 'D'.$item->id, 'paidPrice' => $item->total_price])->all();
        if (($extra = $booking->cargo_price + $booking->payment_fee) > 0) {
            $items[] = ['itemId' => 'cargo', 'paymentTransactionId' => 'Dcargo', 'paidPrice' => $extra];
        }

        $signed = ['SUCCESS', 'DENEME-'.$booking->id, 'TRY', $booking->request_id, $booking->request_id, self::price($total), self::price($total), $data['token']];

        return [
            'status' => 'success', 'paymentStatus' => 'SUCCESS', 'paymentId' => $signed[1], 'currency' => 'TRY', 'basketId' => $booking->request_id,
            'conversationId' => $booking->request_id, 'paidPrice' => $total, 'price' => $total, 'token' => $data['token'], 'fraudStatus' => 1,
            'installment' => $outcome['installment'], 'cardAssociation' => trim('DENEME '.(self::BRANDS[$outcome['brand'] ?? ''] ?? '')), 'lastFourDigits' => null,
            'itemTransactions' => $items, 'signature' => hash_hmac('sha256', implode(':', $signed), (string) config('app.key')),
        ];
    }
}
