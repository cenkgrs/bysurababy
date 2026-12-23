<?php

namespace App\Services\Payments;

use App\Models\Bookings;
use App\Models\Payments;

/** iyzico Checkout Form: kart bilgisi iyzico'nun ödeme sayfasında girilir, siteye hiç uğramaz. */
class IyzicoGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'iyzico';
    }

    public function title(): string
    {
        return 'Kredi / Banka Kartı';
    }

    public function description(): string
    {
        return $this->demo()
            ? 'Deneme modu: örnek kart formu ve 3D ekranı açılır, para çekilmez.'
            : 'iyzico güvenli ödeme sayfasında 3D Secure ile ödeyin.';
    }

    public function available(float $total): bool
    {
        return setting('iyzico_enabled') && ($this->configured() || $this->demo()) && $total > 0;
    }

    private function configured(): bool
    {
        return setting('iyzico_api_key') && setting('iyzico_secret_key');
    }

    /** Anahtarlar girildiği anda deneme modu kapanır. */
    public function demo(): bool
    {
        return ! setting('iyzico_api_key') && ! setting('iyzico_secret_key') && IyzicoSimulator::allowed();
    }

    public function fee(): float
    {
        return 0;
    }

    public function online(): bool
    {
        return true;
    }

    /** Deneme ödemesi, sonradan anahtar girilse bile gerçek iyzico'ya sorulmaz; gerçek ödeme de deneme servisine. */
    public function client(?Payments $payment = null): IyzicoClient
    {
        if ($payment ? $payment->is_demo : $this->demo()) {
            return new IyzicoSimulator;
        }

        $mode = setting('iyzico_mode') === 'sandbox' ? 'sandbox' : 'live';

        return new IyzicoClient((string) setting('iyzico_api_key'), (string) setting('iyzico_secret_key'), config("store.iyzico.$mode"));
    }

    public function start(Bookings $booking): ?string
    {
        $client = $this->client();
        $response = $client->post('/payment/iyzipos/checkoutform/initialize/auth/ecom', $this->payload($booking));

        if (($response['status'] ?? '') !== 'success' || empty($response['paymentPageUrl'])) {
            $error = trim(($response['errorCode'] ?? '').' '.($response['errorMessage'] ?? ''));
            $this->record($booking, ['status' => 'failed', 'error' => mb_substr($error, 0, 500)]);

            throw new PaymentException('Ödeme başlatılamadı: '.($response['errorMessage'] ?? 'bilinmeyen hata'));
        }

        $this->record($booking, ['status' => 'pending', 'token' => $response['token']]);

        return $response['paymentPageUrl'];
    }

    /**
     * Ödeme sonucunu iyzico'ya sorar. Tarayıcıdan veya bildirimden gelen veriye güvenilmez;
     * yalnızca imzası doğrulanan API yanıtı kullanılır.
     *
     * @return array{state:string,error:?string,data:array} state: paid, failed, pending, unknown
     */
    public function result(Payments $payment): array
    {
        if ($payment->is_demo && ! IyzicoSimulator::allowed()) {
            return ['state' => 'failed', 'error' => 'Deneme modu kapalı.', 'data' => []];
        }

        $client = $this->client($payment);
        $r = $client->post('/payment/iyzipos/checkoutform/auth/ecom/detail/', [
            'locale' => 'tr',
            'conversationId' => $payment->request_id,
            'token' => $payment->token,
        ]);

        if (($r['errorCode'] ?? '') === 'connection') {
            return ['state' => 'unknown', 'error' => $r['errorMessage'], 'data' => $r];
        }

        $status = $r['paymentStatus'] ?? null;

        if (($r['status'] ?? '') === 'success' && $status === 'SUCCESS') {
            $signed = $client->verify([
                $status, $r['paymentId'] ?? '', $r['currency'] ?? '', $r['basketId'] ?? '', $r['conversationId'] ?? '',
                IyzicoClient::price($r['paidPrice'] ?? ''), IyzicoClient::price($r['price'] ?? ''), $r['token'] ?? '',
            ], $r['signature'] ?? null);

            $matches = ($r['basketId'] ?? '') === $payment->request_id
                && ($r['currency'] ?? '') === 'TRY'
                && abs((float) ($r['price'] ?? 0) - $payment->amount) < 0.01;

            if (! $signed || ! $matches) {
                report(new PaymentException("iyzico yanıtı doğrulanamadı: {$payment->request_id}"));

                return ['state' => 'unknown', 'error' => 'Ödeme yanıtı doğrulanamadı.', 'data' => $r];
            }

            // fraudStatus 0: iyzico incelemesi sürüyor, 1: onaylandı, -1: reddedildi
            return match ((int) ($r['fraudStatus'] ?? 1)) {
                1 => ['state' => 'paid', 'error' => null, 'data' => $r],
                0 => ['state' => 'pending', 'error' => null, 'data' => $r],
                default => ['state' => 'failed', 'error' => 'Ödeme güvenlik kontrolünden geçemedi.', 'data' => $r],
            };
        }

        if (in_array($status, ['INIT_THREEDS', 'CALLBACK_THREEDS', 'INIT_BANK_TRANSFER', 'PENDING_CREDIT'], true)) {
            return ['state' => 'pending', 'error' => null, 'data' => $r];
        }

        return ['state' => 'failed', 'error' => $r['errorMessage'] ?? 'Ödeme tamamlanmadı.', 'data' => $r];
    }

    public function refund(Bookings $booking, array $lines, float $amount): RefundResult
    {
        $payment = $booking->payments()->where('method', 'iyzico')->where('status', 'paid')->latest('id')->first();

        if (! $payment) {
            return new RefundResult('manual', $amount, note: 'Kart ödemesi kaydı bulunamadı; iyzico panelinden iade edin.');
        }

        $client = $this->client($payment);
        $transactions = $payment->transactions ?? [];
        $untouched = ! collect($transactions)->contains(fn ($t) => ($t['refunded'] ?? 0) > 0);

        // Aynı gün içindeki tam iade "iptal" olarak gönderilir; müşterinin ekstresine hiç yansımaz.
        if ($untouched && $this->coversAll($booking, $lines) && $payment->paid_at?->isToday()) {
            $r = $client->post('/payment/cancel', ['locale' => 'tr', 'conversationId' => $booking->request_id, 'paymentId' => $payment->payment_id, 'ip' => $booking->ip ?: '127.0.0.1']);

            if (($r['status'] ?? '') === 'success') {
                foreach ($transactions as &$t) {
                    $t['refunded'] = $t['paid_price'];
                }
                unset($t);
                $payment->update(['transactions' => $transactions]);

                return new RefundResult('done', (float) $payment->paid_amount, (string) $payment->payment_id);
            }
        }

        $done = 0.0;
        $reference = null;
        $remaining = [];
        $remainingAmount = 0.0;
        $error = null;

        foreach ($lines as $id => $quantity) {
            $index = collect($transactions)->search(fn ($t) => (string) $t['item_id'] === (string) $id);

            if ($index === false) {
                continue;
            }

            $t = $transactions[$index];
            $total = $id === 'cargo' ? 1 : $booking->booking_items->firstWhere('id', $id)->quantity;
            $left = round($t['paid_price'] - ($t['refunded'] ?? 0), 2);
            // Son adet iade edilirken yuvarlama farkı kalmasın diye kalanın tamamı gönderilir. Fark hiçbir zaman bir adet tutarına ulaşamaz.
            $price = min($left, round($t['paid_price'] * $quantity / $total, 2));
            $price = $left - $price < min(0.005 * $total + 0.001, $t['paid_price'] / $total / 2) ? $left : $price;

            if ($price <= 0) {
                continue;
            }

            $r = $client->post('/payment/refund', [
                'locale' => 'tr',
                'conversationId' => $booking->request_id,
                'paymentTransactionId' => $t['transaction_id'],
                'price' => IyzicoClient::price($price),
                'currency' => 'TRY',
                'ip' => $booking->ip ?: '127.0.0.1',
            ]);

            if (($r['status'] ?? '') === 'success') {
                $transactions[$index]['refunded'] = round(($t['refunded'] ?? 0) + $price, 2);
                // Her satırdan sonra kaydedilir; yarıda kesilirse aynı satır ikinci kez iade edilmez.
                $payment->update(['transactions' => $transactions]);
                $done += $price;
                $reference = (string) ($r['paymentId'] ?? $payment->payment_id);
            } else {
                $error = $r['errorMessage'] ?? 'bilinmeyen hata';
                $remaining[$id] = $quantity;
                $remainingAmount += $price;
            }
        }

        return $remaining
            ? new RefundResult('failed', round($done, 2), $reference, 'iyzico: '.$error, $remaining, round($remainingAmount, 2))
            : new RefundResult('done', round($done, 2), $reference);
    }

    /** Panelde "Bağlantıyı sına": servise ulaşılıyor mu, anahtarlar geçerli mi? */
    public function test(): array
    {
        if (! setting('iyzico_api_key') || ! setting('iyzico_secret_key')) {
            return [false, 'Önce API anahtarı ve güvenlik anahtarını girip kaydedin.'];
        }

        // Taksit sorgusu para hareketi oluşturmaz ama geçerli anahtar ister.
        $r = $this->client()->post('/payment/iyzipos/installment', ['locale' => 'tr', 'conversationId' => 'test', 'price' => '100']);

        return ($r['status'] ?? '') === 'success'
            ? [true, 'Bağlantı başarılı, anahtarlar geçerli.']
            : [false, 'iyzico yanıtı: '.($r['errorMessage'] ?? 'bilinmeyen hata')];
    }

    private function record(Bookings $booking, array $values): void
    {
        $booking->payments()->create($values + ['method' => 'iyzico', 'amount' => $booking->grand_total]);
    }

    private function coversAll(Bookings $booking, array $lines): bool
    {
        foreach ($booking->booking_items as $item) {
            if (($lines[$item->id] ?? 0) < $item->quantity) {
                return false;
            }
        }

        return $booking->cargo_price + $booking->payment_fee <= 0 || isset($lines['cargo']);
    }

    private function payload(Bookings $booking): array
    {
        $contact = $booking->contact;
        $billing = $booking->billing;
        $price = fn ($value) => IyzicoClient::price((float) $value);

        $items = $booking->booking_items->map(fn ($item) => [
            'id' => (string) $item->id,
            'name' => mb_substr($item->name, 0, 200),
            'category1' => $item->product?->category?->name ?: 'Genel',
            'itemType' => 'PHYSICAL',
            'price' => $price($item->total_price),
        ])->all();

        $extra = $booking->cargo_price + $booking->payment_fee;
        if ($extra > 0) {
            $items[] = ['id' => 'cargo', 'name' => 'Kargo', 'category1' => 'Kargo', 'itemType' => 'VIRTUAL', 'price' => $price($extra)];
        }

        $max = (int) setting('iyzico_installments');

        return [
            'locale' => 'tr',
            'conversationId' => $booking->request_id,
            'price' => $price($booking->grand_total),
            'paidPrice' => $price($booking->grand_total),
            'currency' => 'TRY',
            'basketId' => $booking->request_id,
            'paymentGroup' => 'PRODUCT',
            'callbackUrl' => route('payment.iyzico.callback'),
            'enabledInstallments' => array_values(array_filter([1, 2, 3, 6, 9, 12], fn ($n) => $n <= max(1, $max))),
            'buyer' => [
                'id' => $booking->user_id ? 'U'.$booking->user_id : 'G'.$booking->id,
                'name' => $contact->name,
                'surname' => $contact->surname,
                // Alan zorunlu; kimlik no toplanmadığı için iyzico'nun kabul ettiği genel değer gönderilir.
                'identityNumber' => $billing->type === 'personal' && preg_match('/^\d{11}$/', (string) $billing->tax_no) ? $billing->tax_no : '11111111111',
                'email' => $contact->email,
                'gsmNumber' => self::gsm($contact->phone),
                'registrationAddress' => $billing->address,
                'city' => $billing->city,
                'country' => 'Turkey',
                'zipCode' => (string) $billing->zip_no,
                'ip' => $booking->ip ?: '127.0.0.1',
            ],
            'shippingAddress' => [
                'contactName' => $booking->ship_name.' '.$booking->ship_surname,
                'city' => $booking->ship_city,
                'country' => 'Turkey',
                'address' => $booking->ship_address.' '.$booking->ship_district,
                'zipCode' => (string) $booking->ship_zip_no,
            ],
            'billingAddress' => [
                'contactName' => $billing->firm_name ?: $billing->name.' '.$billing->surname,
                'city' => $billing->city,
                'country' => 'Turkey',
                'address' => $billing->address.' '.$billing->district,
                'zipCode' => (string) $billing->zip_no,
            ],
            'basketItems' => $items,
        ];
    }

    /** 0532 111 22 33 => +905321112233 */
    public static function gsm(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return '+90'.substr($digits, -10);
    }
}
