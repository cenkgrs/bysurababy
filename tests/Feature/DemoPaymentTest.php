<?php

namespace Tests\Feature;

use App\Models\Bookings;
use App\Services\Payments\IyzicoGateway;
use App\Services\Payments\IyzicoSimulator;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DemoPaymentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->set(['iyzico_enabled' => '1', 'iyzico_installments' => '3', 'cargo_price' => '30', 'cargo_free_limit' => '0']);
    }

    /** Siparişi verir, örnek ödeme sayfasının adresini döner. */
    private function begin(int $stock = 5): string
    {
        $product = $this->product(100, $stock);
        $url = $this->checkout([$product->id => 2], ['payment_method' => 'iyzico'])->headers->get('Location');
        $this->assertStringContainsString('/odeme/deneme/'.IyzicoSimulator::PREFIX, $url);

        return $url;
    }

    public function test_card_and_3d_screens_confirm_the_order_and_refund_without_keys(): void
    {
        $url = $this->begin();
        $this->get($url)->assertOk()->assertSee('Deneme ekranı')->assertSee('230,00')->assertDontSee('Bakiye yetersiz')->assertDontSee('name="number"', false);
        $this->post($url, ['card' => 'basarili', 'brand' => 'mastercard', 'installment' => 3])->assertOk()->assertSee('3D Secure')->assertSee('Mastercard')->assertSee('3 taksit');
        $this->post("$url/sonuc", ['card' => 'basarili', 'brand' => 'mastercard', 'installment' => 3, 'code' => '000000'])->assertOk()->assertSee('Kod hatalı');
        $this->assertSame(Bookings::AWAITING_PAYMENT, $this->lastOrder()->status);

        $this->followingRedirects()->post("$url/sonuc", ['card' => 'basarili', 'brand' => 'mastercard', 'installment' => 3, 'code' => IyzicoSimulator::CODE])->assertOk();
        $order = $this->lastOrder();
        $payment = $order->payments()->first();
        $this->assertSame([Bookings::RECEIVED, 'paid', 3, 'DENEME Mastercard'], [$order->status, $order->payment_status, (int) $payment->installment, $payment->card]);
        $this->get($url)->assertRedirect(route('cart'));

        // Sonradan anahtar girilse de deneme ödemesinin iadesi gerçek iyzico'ya gitmez.
        $this->set(['iyzico_api_key' => 'k', 'iyzico_secret_key' => 's']);
        $this->actingAs($this->admin(), 'admin')->get(route('admin.reports.sale', $order->request_id))->assertSee('Deneme, para çekilmedi');
        $this->operate($order, 'cancel');
        $this->assertSame(Bookings::CANCELLED, $order->refresh()->status);
        $this->assertDatabaseHas('refunds', ['request_id' => $order->request_id, 'status' => 'done']);
    }

    public function test_failed_card_and_cancelled_3d_release_the_stock(): void
    {
        foreach ([['card' => 'yetersiz', 'code' => IyzicoSimulator::CODE], ['card' => 'basarili', 'cancel' => '1']] as $input) {
            $url = $this->begin();
            $this->post("$url/sonuc", $input + ['installment' => 1])->assertRedirect();
            $this->get(route('payment.iyzico.callback', ['token' => basename($url)]));
            $order = $this->lastOrder();
            $this->assertSame(Bookings::INCOMPLETE, $order->status);
            $this->assertSame(5, $order->booking_items->first()->product->stock);
        }
    }

    public function test_demo_mode_is_closed_on_a_live_store_and_once_keys_are_saved(): void
    {
        $gateway = app(IyzicoGateway::class);
        $this->assertTrue($gateway->available(100));
        $url = $this->begin();
        $this->post("$url/sonuc", ['card' => 'basarili', 'installment' => 1, 'code' => '1'])->assertOk();
        IyzicoSimulator::finish(basename($url), 'basarili', 1);

        // Yayındaki adres; istek başlığı yerelmiş gibi gelse de açılmaz.
        config(['app.url' => 'https://magaza.example.com']);
        $this->assertFalse($gateway->available(100));
        $this->get($url)->assertNotFound();
        $this->get(route('payment.iyzico.callback', ['token' => basename($url)]));
        $this->assertSame('failed', $this->lastOrder()->payment_status);
        $this->checkout([$this->product()->id => 1], ['payment_method' => 'iyzico'])->assertSessionHasErrors('payment_method');

        config(['app.url' => 'http://localhost']);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])->get($url)->assertNotFound();

        $this->set(['iyzico_api_key' => 'k', 'iyzico_secret_key' => 's']);
        $this->assertFalse($gateway->demo());
        $this->assertNotInstanceOf(IyzicoSimulator::class, $gateway->client());
    }
}
