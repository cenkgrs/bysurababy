<?php

namespace Tests\Feature;

use App\Models\Bookings;
use App\Models\MarketplaceCategories;
use App\Models\MarketplaceListings;
use App\Models\Marketplaces;
use App\Models\Products;
use App\Models\Refunds;
use App\Models\ReturnRequests;
use App\Services\Marketplaces\Drivers\Demo;
use App\Services\Marketplaces\MarketplaceSync;
use App\Services\Marketplaces\RemoteOrder;
use App\Services\OrderService;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['app.url' => 'http://localhost']);
    }

    private function demo(): Marketplaces
    {
        $marketplace = Marketplaces::create(['driver' => 'deneme', 'active' => true, 'orders_from' => now()->subMinute()]);
        $marketplace->driver()->reset();
        $this->beforeApplicationDestroyed(fn () => (new Demo($marketplace))->reset());

        return $marketplace;
    }

    private function trendyol(array $options = []): Marketplaces
    {
        return Marketplaces::create(['driver' => 'trendyol', 'active' => true, 'orders_from' => now()->subDay(), 'orders_at' => now(),
            'credentials' => ['seller_id' => '77', 'api_key' => 'k', 'api_secret' => 's'], 'options' => $options]);
    }

    private function map(Marketplaces $marketplace, Products $product, string $remote = '101', ?array $rules = null): void
    {
        MarketplaceCategories::create(['marketplace_id' => $marketplace->id, 'category_id' => $product->category_id, 'remote_id' => $remote, 'remote_name' => 'Tişört', 'rules' => $rules]);
    }

    private function sync(Marketplaces $marketplace): Marketplaces
    {
        $this->assertTrue(app(MarketplaceSync::class)->run($marketplace));

        return $marketplace->refresh();
    }

    private function sellable(int $stock = 5): Products
    {
        return $this->product(100, $stock, ['barcode' => '8690000000011', 'color' => 'white', 'age' => 'M', 'gender' => 'female', 'photo' => 'demo/a.jpg']);
    }

    /** Ürün gönderilir, onaylanır ve ilk stok bildirilir. */
    private function publish(Marketplaces $marketplace, Products $product): MarketplaceListings
    {
        $this->map($marketplace, $product);
        $this->actingAs($this->admin(), 'admin')->post(route('admin.marketplaces.products.save', $marketplace->driver), ['products' => [$product->id], 'operation' => 'on'])->assertSessionHas('success_message');
        $this->sync($marketplace);
        $this->travel(30)->seconds();
        // Örnek pazaryeri gerçek saati kullanır.
        $file = storage_path('app/private/deneme-pazaryeri-test.json');
        $data = json_decode(file_get_contents($file), true);
        foreach ($data['products'] as &$row) {
            $row['at'] -= 30;
        }
        file_put_contents($file, json_encode($data));
        $this->sync($marketplace);

        return MarketplaceListings::where('product_id', $product->id)->sole();
    }

    private function remote(string $barcode = '8690000000011'): array
    {
        return json_decode(file_get_contents(storage_path('app/private/deneme-pazaryeri-test.json')), true)['products'][$barcode];
    }

    public function test_stock_price_and_status_follow_the_store(): void
    {
        $marketplace = $this->demo();
        $product = $this->sellable();
        $listing = $this->publish($marketplace, $product);
        $this->assertSame(['active', 5, 100.0], [$listing->state, $listing->sent_stock, $listing->sent_price]);

        $marketplace->update(['options' => ['markup' => 20, 'reserve' => 2]]);
        $this->sync($marketplace);
        $this->assertEquals([3, 120], [$this->remote()['stock'], $this->remote()['price']]);

        // Mağazada kapanan ürün orada da kapanır, açılınca stoğuyla açılır.
        $product->update(['status' => 0]);
        $this->sync($marketplace);
        $this->assertSame([false, 0], [$this->remote()['open'], $this->remote()['stock']]);
        $this->assertSame('closed', $listing->refresh()->shown_state);

        $product->update(['status' => 1]);
        $this->sync($marketplace);
        $this->assertSame([true, 3], [$this->remote()['open'], $this->remote()['stock']]);

        // Mağazadan silinen ürün önce kapatılır, sonra listeden düşer.
        $product->delete();
        $this->sync($marketplace);
        $this->assertFalse($this->remote()['open']);
        $this->assertSame(0, MarketplaceListings::count());
        $this->assertNull($marketplace->refresh()->error);
    }

    public function test_store_order_reduces_marketplace_stock_by_itself(): void
    {
        $marketplace = $this->demo();
        $product = $this->sellable();
        $this->publish($marketplace, $product);
        $this->set(['bank_enabled' => '1', 'bank_accounts' => 'Örnek Bank - TR00']);

        $this->checkout([$product->id => 2])->assertSessionHasNoErrors();
        $this->assertSame(3, $product->refresh()->stock);
        $this->assertSame(3, $this->remote()['stock']);
    }

    public function test_marketplace_order_is_managed_from_the_panel(): void
    {
        $marketplace = $this->demo();
        $product = $this->sellable();
        $this->publish($marketplace, $product);

        $this->post(route('admin.marketplaces.action', ['deneme', 'siparis']))->assertRedirect(route('admin.reports.sales'));
        $order = $this->lastOrder();
        $this->assertSame(['marketplace', Bookings::RECEIVED, 100.0, 50.0], [$order->payment_method, $order->status, $order->grand_total, $order->total_earning]);
        $this->assertSame(4, $product->refresh()->stock);

        $this->sync($marketplace);
        $this->assertSame([1, 4], [Bookings::count(), $product->refresh()->stock]);
        $this->get(route('admin.reports.sales', ['method' => "m-$marketplace->id"]))->assertOk()->assertSee('Deneme Pazaryeri');
        $this->get(route('admin.reports.sale', $order->request_id))->assertOk()->assertSee('İptal nedeni')->assertDontSee('Kargoya Ver');

        $this->operate($order, 'ship')->assertStatus(422);
        $this->operate($order, 'prepare')->assertSessionHas('success_message');
        $this->assertSame(Bookings::PREPARING, $order->refresh()->status);

        $this->operate($order, 'cancel')->assertSessionHas('error_message');
        $this->operate($order, 'cancel', ['reason' => '1'])->assertSessionHas('success_message');
        $this->assertSame([Bookings::CANCELLED, 5], [$order->refresh()->status, $product->refresh()->stock]);
        $this->assertSame('done', Refunds::sole()->status);
        $this->sync($marketplace);
        $this->assertSame(5, $product->refresh()->stock);
    }

    public function test_marketplace_return_is_approved_from_the_panel(): void
    {
        $marketplace = $this->demo();
        $product = $this->sellable();
        $this->publish($marketplace, $product);
        $this->post(route('admin.marketplaces.action', ['deneme', 'siparis']));
        $order = $this->lastOrder();

        $file = storage_path('app/private/deneme-pazaryeri-test.json');
        $data = json_decode(file_get_contents($file), true);
        $data['orders'][$order->marketplace_package]['accepted'] = time() - 300;
        file_put_contents($file, json_encode($data));
        $this->sync($marketplace);
        $this->assertSame(Bookings::DELIVERED, $order->refresh()->status);
        $this->assertSame('Deneme Kargo', $order->cargo->carrier_label);

        $this->post(route('admin.marketplaces.action', ['deneme', 'iade']))->assertRedirect(route('admin.returns'));
        $return = ReturnRequests::sole();
        $this->get(route('admin.returns'))->assertOk()->assertSee('İadeyi Onayla');
        $this->post(route('admin.returns.operate', $return->id), ['operation' => 'reject', 'admin_note' => 'x'])->assertStatus(422);
        $this->post(route('admin.returns.operate', $return->id), ['operation' => 'complete', 'restock' => 1])->assertSessionHas('success_message');
        $this->assertSame([Bookings::RETURNED, 5, 'completed'], [$order->refresh()->status, $product->refresh()->stock, $return->refresh()->status]);
        $this->sync($marketplace);
        $this->assertSame([1, 5], [ReturnRequests::count(), $product->refresh()->stock]);
    }

    public function test_missing_information_is_explained_and_retried(): void
    {
        $marketplace = $this->demo();
        $product = $this->product(100, 5, ['color' => 'white', 'photo' => 'demo/a.jpg']);
        $this->actingAs($this->admin(), 'admin');
        $this->post(route('admin.marketplaces.products.save', 'deneme'), ['products' => [$product->id], 'operation' => 'on']);
        $listing = MarketplaceListings::sole();
        $this->assertStringContainsString('karşılığı seçilmedi', $listing->message);

        $this->post(route('admin.marketplaces.category.save', ['deneme', $product->category_id, 0]), ['remote_id' => '101'])->assertRedirect();
        $this->assertStringContainsString('Barkod', $listing->refresh()->message);
        $product->update(['barcode' => '222']);
        MarketplaceSync::changed([$product->id]);
        $this->post(route('admin.marketplaces.action', ['deneme', 'esitle']));
        $this->assertStringContainsString('cinsiyeti yazılmamış', $listing->refresh()->message);
        $this->get(route('admin.marketplaces.category', ['deneme', $product->category_id, 0]))->assertOk()->assertSee('Cinsiyet');

        $url = route('admin.marketplaces.category.save', ['deneme', $product->category_id, 0]);
        $this->post($url, ['rules' => ['3' => ['source' => 'fixed', 'value' => 'Uzaylı']]])->assertSessionHas('error_message');
        $this->post($url, ['rules' => ['1' => ['source' => 'color', 'map' => ['white' => 'Kırık Beyaz']], '3' => ['source' => 'fixed', 'value' => 'unisex']]])->assertSessionHas('success_message');
        $this->assertSame(['source' => 'fixed', 'value' => 'Unisex'], MarketplaceCategories::sole()->rules['3']);
        $this->assertSame('sent', $listing->refresh()->state);

        foreach (['marketplaces.products', 'marketplaces.categories', 'marketplaces.connection'] as $page) {
            $this->get(route("admin.$page", 'deneme'))->assertOk();
        }
        $this->get(route('admin.marketplaces'))->assertOk()->assertSee('Trendyol')->assertSee('N11');
        $this->get(route('admin.marketplaces.products', ['trendyol']))->assertRedirect(route('admin.marketplaces.connection', 'trendyol'));
    }

    public function test_oversold_order_does_not_create_stock_when_cancelled(): void
    {
        $marketplace = $this->demo();
        $product = $this->sellable(1);
        $order = fn (int $status) => new RemoteOrder('P1', 'S1', $status, now(), ['name' => 'A'], ['name' => 'A'], [
            ['id' => '1', 'barcode' => '8690000000011', 'sku' => '', 'name' => 'Ürün', 'variant' => '', 'quantity' => 3, 'price' => 90.0],
            ['id' => '2', 'barcode' => 'yok', 'sku' => '', 'name' => 'Bilinmeyen', 'variant' => '', 'quantity' => 1, 'price' => 10.0],
        ]);

        $booking = app(OrderService::class)->importMarketplaceOrder($marketplace, $order(Bookings::SHIPPED));
        $this->assertSame([Bookings::SHIPPED, 280.0, 0], [$booking->status, $booking->grand_total, $product->refresh()->stock]);
        $this->assertCount(2, $booking->events->filter(fn ($e) => str_starts_with($e->text, 'DİKKAT')));
        app(OrderService::class)->importMarketplaceOrder($marketplace, $order(Bookings::RECEIVED));
        $this->assertSame(Bookings::SHIPPED, $booking->refresh()->status);
        app(OrderService::class)->importMarketplaceOrder($marketplace, $order(Bookings::CANCELLED));
        $this->assertSame([Bookings::CANCELLED, 1], [$booking->refresh()->status, $product->refresh()->stock]);
        $this->actingAs($this->admin(), 'admin')->get(route('admin.reports.sale', $booking->request_id))->assertOk();
    }

    public function test_trendyol_requests_match_the_documentation(): void
    {
        config(['app.url' => 'https://magaza.example.com']);
        url()->forceRootUrl('https://magaza.example.com');
        url()->forceScheme('https');
        $marketplace = $this->trendyol(['brand' => 'Velora', 'markup' => 10]);
        $product = $this->sellable();
        $this->map($marketplace, $product, '411');
        MarketplaceSync::add($marketplace, $product);
        $approved = false;

        Http::fake(function (Request $request) use (&$approved, $product) {
            $url = $request->url();

            return Http::response(match (true) {
                str_contains($url, '/brands/by-name') => str_contains(urldecode($url), 'name=Velora') ? [['id' => 9, 'name' => 'Velora']] : [],
                str_contains($url, '/values') => ['totalPages' => 1, 'content' => str_contains($url, '/338/') ? [['attributeValueId' => 6, 'attributeValueName' => 'M']] : [['attributeValueId' => 5, 'attributeValueName' => 'Kadın / Kız']]],
                str_contains($url, '/categories/411/attributes') => ['categoryAttributes' => [
                    ['attribute' => ['id' => 338, 'name' => 'Beden'], 'required' => true, 'allowCustom' => false, 'varianter' => true],
                    ['attribute' => ['id' => 47, 'name' => 'Renk'], 'required' => true, 'allowCustom' => true, 'slicer' => true],
                    ['attribute' => ['id' => 343, 'name' => 'Cinsiyet'], 'required' => true, 'allowCustom' => false],
                    ['attribute' => ['id' => 12, 'name' => 'Kumaş'], 'required' => false, 'allowCustom' => false],
                ]],
                str_contains($url, '/product/'.$product->barcode) => $approved ? ['barcode' => $product->barcode, 'approved' => true, 'archived' => false] : ['barcode' => null],
                str_contains($url, '/batch-requests/') => ['status' => 'COMPLETED', 'items' => [['status' => 'SUCCESS', 'requestItem' => ['barcode' => $product->barcode]]]],
                str_contains($url, '/orders') || str_contains($url, '/claims') => ['totalPages' => 0, 'content' => []],
                default => ['batchRequestId' => 'b-'.md5($url)],
            });
        });

        $this->assertNull($this->sync($marketplace)->error);
        $this->assertNull(MarketplaceListings::sole()->message);
        Http::assertSent(function (Request $r) use ($product) {
            if (! str_ends_with($r->url(), '/product/sellers/77/v2/products')) {
                return false;
            }
            $item = $r['items'][0];

            return $r->hasHeader('Authorization', 'Basic '.base64_encode('k:s')) && $r->hasHeader('User-Agent', '77 - SelfIntegration')
                && $item['barcode'] === $product->barcode && $item['brandId'] === 9 && $item['categoryId'] === 411 && $item['salePrice'] == 110 && $item['quantity'] === 5 && $item['vatRate'] === 10
                && str_starts_with($item['images'][0]['url'], 'https://magaza.example.com/uploads/')
                && $item['attributes'] == [['attributeId' => 338, 'attributeValueId' => 6], ['attributeId' => 47, 'customAttributeValue' => 'Beyaz'], ['attributeId' => 343, 'attributeValueId' => 5]];
        });

        $approved = true;
        $this->sync($marketplace);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/price-and-inventory') && $r['items'] == [['barcode' => $product->barcode, 'quantity' => 5, 'salePrice' => 110, 'listPrice' => 110]]);

        $product->update(['status' => 0]);
        $this->sync($marketplace);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/archive-state') && $r['items'] === [['barcode' => $product->barcode, 'archived' => true]]);
        $this->assertNull($marketplace->refresh()->error);
    }

    public function test_trendyol_orders_and_errors(): void
    {
        $marketplace = $this->trendyol();
        $product = $this->sellable();
        $status = 'Created';
        Http::fake(function (Request $request) use (&$status) {
            if (str_contains($request->url(), '/claims')) {
                return Http::response(['content' => []]);
            }
            if ($request->method() === 'PUT') {
                return Http::response([]);
            }

            return Http::response(['totalPages' => 1, 'content' => [[
                'shipmentPackageId' => 555, 'orderNumber' => '10001', 'status' => $status, 'orderDate' => now()->addHours(3)->getTimestampMs(), 'lastModifiedDate' => now()->getTimestampMs(),
                'customerFirstName' => 'Ayşe', 'customerLastName' => 'Yılmaz', 'customerEmail' => 'x@pazaryeri.example', 'cargoProviderName' => 'Trendyol Express', 'cargoTrackingNumber' => 7330001,
                'shipmentAddress' => ['firstName' => 'Ayşe', 'lastName' => 'Yılmaz', 'city' => 'İzmir', 'district' => 'Konak', 'fullAddress' => 'Sokak 1'], 'invoiceAddress' => ['firstName' => 'Ayşe', 'lastName' => 'Yılmaz'],
                'lines' => [['lineId' => 1, 'barcode' => '8690000000011', 'productName' => 'Ürün', 'quantity' => 2, 'lineUnitPrice' => 95.5]],
            ]]]);
        });

        $this->sync($marketplace);
        $order = $this->lastOrder();
        $this->assertSame([191.0, 3, 'İzmir', '7330001'], [$order->grand_total, $product->refresh()->stock, $order->ship_city, $order->cargo->tracking_no]);
        $this->assertEqualsWithDelta(now()->timestamp, $order->created_at->timestamp, 5);

        $this->operate($order, 'prepare')->assertSessionHas('success_message');
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && str_ends_with($r->url(), '/shipment-packages/555') && $r['status'] === 'Picking' && $r['lines'] === [['lineId' => 1, 'quantity' => 2]]);

        $status = 'Delivered';
        $this->sync($marketplace);
        $this->assertSame(Bookings::DELIVERED, $order->refresh()->status);

        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['message' => 'x'], 401)]);
        $this->assertStringContainsString('bilgileri kabul etmedi', $this->sync($marketplace)->error);
        $this->actingAs($this->admin(), 'admin')->post(route('admin.marketplaces.save', 'trendyol'), ['credentials' => ['seller_id' => '77', 'api_key' => 'k', 'api_secret' => ''], 'active' => 1, 'options' => ['brand' => '', 'markup' => '12,5', 'reserve' => 0, 'vat_rate' => 10, 'desi' => 1]])
            ->assertSessionHas('error_message');
        $marketplace->refresh();
        $this->assertSame([false, 's', '12.5'], [$marketplace->active, $marketplace->secrets['api_secret'], $marketplace->option('markup')]);
    }

    public function test_n11_uses_stock_code_and_closes_with_zero_stock(): void
    {
        $marketplace = Marketplaces::create(['driver' => 'n11', 'active' => true, 'orders_from' => now()->subHour(), 'orders_at' => now(), 'credentials' => ['app_key' => 'k', 'app_secret' => 's'], 'options' => ['shipment_template' => 'Standart']]);
        $product = $this->sellable();
        MarketplaceSync::add($marketplace, $product);
        $sku = MarketplaceListings::sole()->sku;
        Http::fake([
            '*/ms/product-query*' => Http::response(['content' => [['stockCode' => $sku, 'status' => 'Active']]]),
            '*/task-details/*' => Http::response(['status' => 'PROCESSED', 'skus' => ['totalPages' => 1, 'content' => [['itemCode' => $sku, 'status' => 'SUCCESS']]]]),
            '*/price-stock-update' => Http::response(['id' => 12, 'status' => 'IN_QUEUE']),
            '*/shipmentPackages*' => Http::response(['totalPages' => 0, 'content' => []]),
        ]);

        $this->assertNull($this->sync($marketplace)->error);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/price-stock-update') && $r->hasHeader('appkey', 'k') && $r['payload']['skus'][0] == ['stockCode' => $sku, 'listPrice' => 100, 'salePrice' => 100, 'quantity' => 5, 'currencyType' => 'TL']);
        $product->update(['status' => 0]);
        $this->assertNull($this->sync($marketplace)->error);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/price-stock-update') && $r['payload']['skus'][0]['quantity'] === 0);
        $this->assertSame('closed', MarketplaceListings::sole()->shown_state);
    }
}
