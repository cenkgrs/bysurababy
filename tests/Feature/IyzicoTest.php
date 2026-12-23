<?php

namespace Tests\Feature;

use App\Models\Bookings;
use App\Models\Payments;
use App\Models\Refunds;
use App\Services\OrderService;
use App\Services\Payments\IyzicoClient;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IyzicoTest extends TestCase
{
    private const SECRET = 'sandbox-secret';

    private array $calls = [];

    private string $status = 'SUCCESS';

    private array $tamper = [];

    private bool $refundFails = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->set(['iyzico_enabled' => '1', 'iyzico_mode' => 'sandbox', 'iyzico_api_key' => 'sandbox-key', 'iyzico_secret_key' => self::SECRET, 'cargo_price' => '30', 'cargo_free_limit' => '0']);

        // iyzico API'sinin kullanılan uçları
        Http::fake(function (Request $request) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $data = $request->data();
            $this->calls[] = [$path, $data];

            return Http::response(match ($path) {
                '/payment/iyzipos/checkoutform/initialize/auth/ecom' => ['status' => 'success', 'token' => 'tok-'.$data['basketId'], 'paymentPageUrl' => 'https://sandbox-cpp.iyzipay.com/?token=x'],
                '/payment/iyzipos/checkoutform/auth/ecom/detail/' => $this->detail($data),
                '/payment/refund' => $this->refundFails ? ['status' => 'failure', 'errorCode' => '1', 'errorMessage' => 'Bakiye yetersiz'] : ['status' => 'success', 'paymentId' => '900'],
                '/payment/cancel' => ['status' => 'success', 'paymentId' => '900'],
                default => ['status' => 'failure', 'errorMessage' => 'bilinmeyen uç'],
            });
        });
    }

    private function detail(array $request): array
    {
        if ($this->status !== 'SUCCESS') {
            return ['status' => 'success', 'paymentStatus' => $this->status, 'errorMessage' => 'Kart limiti yetersiz'];
        }

        $booking = Bookings::where('request_id', $request['conversationId'])->first();
        $total = $booking->grand_total;
        $r = ['paymentStatus' => 'SUCCESS', 'paymentId' => '900', 'currency' => 'TRY', 'basketId' => $booking->request_id, 'conversationId' => $booking->request_id,
            'paidPrice' => $total, 'price' => $total, 'token' => $request['token']];
        $signature = hash_hmac('sha256', implode(':', [$r['paymentStatus'], $r['paymentId'], $r['currency'], $r['basketId'], $r['conversationId'],
            IyzicoClient::price($total), IyzicoClient::price($total), $r['token']]), self::SECRET);
        $items = $booking->booking_items->map(fn ($i) => ['itemId' => (string) $i->id, 'paymentTransactionId' => 't'.$i->id, 'paidPrice' => $i->total_price])
            ->push(['itemId' => 'cargo', 'paymentTransactionId' => 'tc', 'paidPrice' => $booking->cargo_price])->all();

        return array_replace($r + ['status' => 'success', 'signature' => $signature, 'fraudStatus' => 1, 'installment' => 3, 'cardAssociation' => 'VISA', 'lastFourDigits' => '0008', 'itemTransactions' => $items], $this->tamper);
    }

    private function pay(array $cart): Bookings
    {
        $this->checkout($cart, ['payment_method' => 'iyzico'])->assertRedirect('https://sandbox-cpp.iyzipay.com/?token=x');
        $booking = $this->lastOrder();
        $this->post('/odeme/iyzico/donus', ['token' => 'tok-'.$booking->request_id])->assertStatus(303);

        return $booking->refresh();
    }

    private function refundCalls(): array
    {
        return array_values(array_filter($this->calls, fn ($c) => in_array($c[0], ['/payment/refund', '/payment/cancel'])));
    }

    public function test_authorization_header_matches_the_official_sdk(): void
    {
        // Beklenen değer iyzipay-php 2.x IyziAuthV2Generator ile üretildi.
        $header = (new IyzicoClient('sandbox-key', self::SECRET, 'https://x'))->authorization('/payment/refund', '{"price":"10.5"}', 'rnd123');

        $this->assertSame('IYZWSv2 YXBpS2V5OnNhbmRib3gta2V5JnJhbmRvbUtleTpybmQxMjMmc2lnbmF0dXJlOmNkMWVkMGFlNzhjNjEwOGI4MzhjMzM1ODdlNGJmM2YyZjE3Mzg1NjQxOTU3NGM2OWJhZmNmNzM2ZjMyNzUyYzI=', $header);
    }

    public function test_paid_order_is_confirmed_and_basket_total_matches(): void
    {
        $product = $this->product(199.90, 5);
        $booking = $this->pay([$product->id => 2]);

        $this->assertSame([Bookings::RECEIVED, 'paid', 429.80, 3], [$booking->status, $booking->payment_status, $booking->grand_total, $product->refresh()->stock]);

        $start = $this->calls[0][1];
        $this->assertSame('429.8', $start['price']);
        $this->assertEqualsWithDelta(429.80, array_sum(array_column($start['basketItems'], 'price')), 0.001);
        $this->assertSame('+905321112233', $start['buyer']['gsmNumber']);

        // Müşteri dönünce sepet boşalır ve teşekkür sayfasını görür; ikinci bildirim hiçbir şeyi değiştirmez.
        $this->get($booking->public_url)->assertOk()->assertSee('Siparişiniz Alındı')->assertSessionMissing('cart');
        $this->post('/odeme/iyzico/bildirim', ['token' => 'tok-'.$booking->request_id, 'status' => 'FAILURE'])->assertOk();
        $this->assertSame(Bookings::RECEIVED, $booking->refresh()->status);
        $this->assertSame(3, $product->refresh()->stock);
        $this->assertCount(1, $booking->events()->where('text', 'Kart ödemesi alındı.')->get());
    }

    public function test_failed_payment_releases_stock_and_keeps_the_cart(): void
    {
        $this->status = 'FAILURE';
        $product = $this->product(50, 1);
        $booking = $this->pay([$product->id => 1]);

        $this->assertSame(Bookings::INCOMPLETE, $booking->status);
        $this->assertSame(1, $product->refresh()->stock);
        $this->get($booking->public_url)->assertRedirect(route('booking'))->assertSessionHas('cart', [$product->id => 1]);
    }

    public function test_forged_or_mismatching_responses_are_never_accepted(): void
    {
        foreach ([['signature' => 'sahte'], ['price' => 1.0], ['basketId' => 'BASKA'], ['currency' => 'USD']] as $tamper) {
            $this->tamper = $tamper;
            $booking = $this->pay([$this->product(75, 3)->id => 1]);
            $this->assertSame(Bookings::AWAITING_PAYMENT, $booking->status);
            $this->assertNotSame('paid', $booking->payment_status);
            $this->flushSession();
        }
    }

    public function test_returning_without_paying_frees_own_reservation(): void
    {
        $product = $this->product(50, 1);
        $this->checkout([$product->id => 1], ['payment_method' => 'iyzico']);
        $this->assertSame(0, $product->refresh()->stock);

        $this->status = 'FAILURE';
        $this->get('/booking')->assertOk()->assertSee($product->name);
        $this->assertSame(1, $product->refresh()->stock);
    }

    public function test_stale_payment_is_checked_before_it_is_closed(): void
    {
        $product = $this->product(50, 2);
        $this->checkout([$product->id => 1], ['payment_method' => 'iyzico']);
        $paid = $this->lastOrder();
        $this->travel(50)->minutes();
        app(OrderService::class)->expireStale();
        $this->assertSame(Bookings::RECEIVED, $paid->refresh()->status);

        $this->flushSession();
        $this->checkout([$product->id => 1], ['payment_method' => 'iyzico']);
        $this->status = 'FAILURE';
        $this->travel(50)->minutes();
        app(OrderService::class)->expireStale();
        $this->assertSame(Bookings::INCOMPLETE, $this->lastOrder()->status);
        $this->assertSame(1, $product->refresh()->stock);
    }

    public function test_same_day_cancel_voids_the_whole_payment(): void
    {
        $product = $this->product(100, 5);
        $booking = $this->pay([$product->id => 2]);
        $this->post(route('order.cancel', [$booking->request_id, $booking->public_token]))->assertRedirect();

        $this->assertSame([Bookings::CANCELLED, 'refunded', 230.0, 5], [$booking->refresh()->status, $booking->payment_status, $booking->refunded_total, $product->refresh()->stock]);
        $this->assertSame(['/payment/cancel'], array_column($this->refundCalls(), 0));
    }

    public function test_partial_return_refunds_only_returned_items_once(): void
    {
        $product = $this->product(33.33, 5);
        $booking = $this->pay([$product->id => 3]);
        $this->operate($booking, 'ship', ['carrier_id' => 'none']);
        $this->operate($booking, 'deliver');
        $item = $booking->booking_items->first();
        $url = route('order.return.store', [$booking->request_id, $booking->public_token]);

        $this->post($url, ['quantity' => [$item->id => 4], 'reason' => 'Vazgeçtim'])->assertSessionHas('error_message');
        $this->post($url, ['quantity' => [$item->id => 1], 'reason' => 'Vazgeçtim'])->assertSessionHas('success_message');
        $return = $booking->returns()->first();
        $this->post(route('admin.returns.operate', $return->id), ['operation' => 'complete', 'restock' => '1'])->assertSessionHas('success_message');
        $this->post(route('admin.returns.operate', $return->id), ['operation' => 'complete', 'restock' => '1'])->assertSessionHas('error_message');

        $this->assertCount(1, $this->refundCalls());
        $this->assertSame(['t'.$item->id, '33.33'], [$this->refundCalls()[0][1]['paymentTransactionId'], $this->refundCalls()[0][1]['price']]);
        $this->assertSame(['partial_refund', 33.33, 3], [$booking->refresh()->payment_status, $booking->refunded_total, $product->refresh()->stock]);
    }

    public function test_failed_refund_stays_visible_and_can_be_retried(): void
    {
        $booking = $this->pay([$this->product(100, 5)->id => 1]);
        $this->travel(2)->days();
        $this->refundFails = true;
        $this->operate($booking, 'cancel');

        $refund = Refunds::first();
        $this->assertSame(['failed', 130.0, 0.0], [$refund->status, $refund->amount, $booking->refresh()->refunded_total]);

        $this->refundFails = false;
        $this->post(route('admin.refunds.operate', $refund->id), ['operation' => 'retry'])->assertSessionHas('success_message');
        $this->assertSame(['done', 130.0, 'refunded'], [$refund->refresh()->status, $booking->refresh()->refunded_total, $booking->payment_status]);
        $this->post(route('admin.refunds.operate', $refund->id), ['operation' => 'retry'])->assertSessionHas('error_message');
    }

    public function test_rejected_keys_show_the_reason_and_do_not_hold_stock(): void
    {
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['status' => 'failure', 'errorCode' => '1001', 'errorMessage' => 'api bilgileri bulunamadı'])]);
        $product = $this->product(50, 1);
        $this->checkout([$product->id => 1], ['payment_method' => 'iyzico'])->assertRedirect(route('booking'))->assertSessionHas('error_message', 'Ödeme başlatılamadı: api bilgileri bulunamadı');
        $this->assertSame(1, $product->refresh()->stock);
        $this->assertSame('failed', Payments::first()->status);
    }
}
