<?php

namespace Tests;

use App\Models\Admin;
use App\Models\Bookings;
use App\Models\Categories;
use App\Models\Prices;
use App\Models\Products;
use App\Services\Cart;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function set(array $settings): void
    {
        app(Settings::class)->set($settings);
    }

    protected function product(float $price = 100, int $stock = 5, array $attributes = []): Products
    {
        $category = Categories::firstOrCreate(['slug' => 'genel'], ['name' => 'Genel']);
        $priceRow = Prices::create(['purchase_price' => $price / 2, 'sale_price' => $price, 'product_id' => 0]);

        return Products::create($attributes + ['name' => 'Ürün '.$priceRow->id, 'code' => 'K'.$priceRow->id, 'category_id' => $category->id, 'price_id' => $priceRow->id, 'stock' => $stock, 'status' => 1]);
    }

    protected function admin(): Admin
    {
        return Admin::firstOrCreate(['email' => 'admin@example.com'], ['name' => 'Yönetici', 'password' => 'secret123']);
    }

    protected function checkout(array $cart, array $overrides = [])
    {
        $total = collect($cart)->map(fn ($q, $id) => Products::find($id)->price->sale_price * $q)->sum();

        return $this->withSession(['cart' => $cart])->post('/booking', array_replace_recursive([
            'cart_total' => (string) round($total, 2),
            'contact' => ['name' => 'Ayşe', 'surname' => 'Yılmaz', 'email' => 'ayse@example.com', 'phone' => '0532 111 22 33'],
            'name' => 'Ayşe', 'surname' => 'Yılmaz', 'phone' => '0532 111 22 33', 'city' => 'İstanbul', 'district' => 'Kadıköy', 'address' => 'Deneme Sok. 1',
            'is_company' => 'individual', 'payment_method' => 'bank', 'contract' => '1',
        ], $overrides));
    }

    /** Gerçekte her istek ayrı süreçte çalışır; istek başına tutulan nesneler testte de yenilenir. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->forgetInstance(Cart::class);
        foreach ($this->app['router']->getRoutes() as $route) {
            $route->flushController();
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    protected function lastOrder(): Bookings
    {
        return Bookings::latest('id')->firstOrFail();
    }

    protected function operate(Bookings $booking, string $operation, array $data = [])
    {
        return $this->actingAs($this->admin(), 'admin')->post(route('admin.reports.sale.operate', $booking->request_id), ['operation' => $operation] + $data);
    }
}
