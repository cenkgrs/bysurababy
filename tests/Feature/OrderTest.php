<?php

namespace Tests\Feature;

use App\Mail\StoreMail;
use App\Models\Bookings;
use App\Models\Products;
use App\Models\Refunds;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->set(['bank_enabled' => '1', 'bank_accounts' => 'Örnek Bank - TR00', 'cod_enabled' => '1', 'cod_fee' => '20', 'cod_limit' => '500', 'cargo_price' => '30', 'cargo_free_limit' => '400', 'contact_email' => 'magaza@example.com']);
    }

    public function test_bank_order_from_placement_to_return(): void
    {
        Mail::fake();
        $product = $this->product(100, 5);
        $this->checkout([$product->id => 2])->assertRedirect()->assertSessionMissing('cart');
        $booking = $this->lastOrder();
        $this->assertSame([Bookings::AWAITING_PAYMENT, 230.0, 100.0, 3], [$booking->status, $booking->grand_total, $booking->total_earning, $product->refresh()->stock]);
        $this->get($booking->public_url)->assertOk()->assertSee('Örnek Bank - TR00');

        $this->operate($booking, 'paid')->assertSessionHas('success_message');
        $this->operate($booking, 'paid')->assertSessionHas('error_message');
        $this->operate($booking, 'prepare');
        $this->operate($booking, 'deliver')->assertSessionHas('error_message');
        $this->operate($booking, 'ship', ['carrier_id' => 'none', 'tracking_no' => '123']);
        $this->operate($booking, 'cancel')->assertSessionHas('error_message');
        $this->operate($booking, 'deliver');
        $this->assertSame(Bookings::DELIVERED, $booking->refresh()->status);

        $item = $booking->booking_items->first();
        $this->post(route('order.return.store', [$booking->request_id, $booking->public_token]), ['quantity' => [$item->id => 2], 'reason' => 'Vazgeçtim'])->assertSessionHas('success_message');
        $this->post(route('admin.returns.operate', $booking->returns()->first()->id), ['operation' => 'complete', 'refund_cargo' => '1', 'restock' => '1']);
        $refund = Refunds::first();
        $this->assertSame(['manual', 230.0, 0.0], [$refund->status, $refund->amount, $booking->refresh()->refunded_total]);
        $this->post(route('admin.refunds.operate', $refund->id), ['operation' => 'done']);
        $this->assertSame([Bookings::RETURNED, 'refunded', 5], [$booking->refresh()->status, $booking->payment_status, $product->refresh()->stock]);

        Mail::assertSent(StoreMail::class, fn ($mail) => $mail->hasTo('ayse@example.com'));
        Mail::assertSent(StoreMail::class, fn ($mail) => $mail->hasTo('magaza@example.com'));
    }

    public function test_return_period_ends(): void
    {
        $this->checkout([$this->product()->id => 1]);
        $booking = $this->lastOrder();
        foreach (['paid', 'ship', 'deliver'] as $operation) {
            $this->operate($booking, $operation, ['carrier_id' => 'none']);
        }
        $this->assertTrue($booking->fresh()->canReturn());
        $this->travel(15)->days();
        $this->assertFalse($booking->fresh()->canReturn());
    }

    public function test_cash_on_delivery_fee_limit_and_free_cargo(): void
    {
        $this->checkout([$this->product(400, 5)->id => 1], ['payment_method' => 'cod']);
        $booking = $this->lastOrder();
        $this->assertSame([Bookings::RECEIVED, 0.0, 420.0], [$booking->status, $booking->cargo_price, $booking->grand_total]);

        $this->flushSession();
        $this->checkout([$this->product(600, 5)->id => 1], ['payment_method' => 'cod'])->assertSessionHasErrors('payment_method');
    }

    public function test_price_or_stock_change_must_be_confirmed_again(): void
    {
        $product = $this->product(100, 5);
        $this->checkout([$product->id => 1], ['cart_total' => '1'])->assertRedirect(route('booking'))->assertSessionHas('error_message');
        $product->update(['stock' => 1]);
        $this->checkout([$product->id => 3], ['cart_total' => '300'])->assertRedirect(route('booking'));
        $this->assertSame(0, Bookings::count());
    }

    public function test_orders_are_private(): void
    {
        [$owner, $other] = [$this->user('a@example.com'), $this->user('b@example.com')];
        $this->actingAs($owner);
        $this->checkout([$this->product()->id => 1]);
        $booking = $this->lastOrder();
        $address = $owner->id && $booking->address_id;

        $this->get(route('order', $booking->request_id))->assertOk();
        $this->actingAs($other)->get(route('order', $booking->request_id))->assertNotFound();
        $this->get(route('order.public', [$booking->request_id, 'yanlis']))->assertNotFound();
        $this->post(route('order.cancel', [$booking->request_id, 'yanlis']))->assertNotFound();
        $this->post(route('deleteAddress', $booking->address_id));
        $this->assertTrue($address);
        $this->assertDatabaseHas('addresses', ['id' => $booking->address_id]);
        $this->withSession(['cart' => []])->checkout([$this->product()->id => 1], ['address_id' => $booking->address_id])->assertSessionHasErrors('address_id');

        $this->post('/siparis-takip', ['order_no' => $booking->order_no, 'email' => 'baska@example.com'])->assertSessionHas('error_message');
        $this->post('/siparis-takip', ['order_no' => strtolower($booking->order_no), 'email' => 'ayse@example.com'])->assertRedirect($booking->public_url);
    }

    public function test_cart_never_exceeds_stock_and_hidden_products_are_not_sold(): void
    {
        $product = $this->product(10, 2);
        $this->postJson('/add-to-cart', ['id' => $product->id, 'quantity' => 9])->assertJson(['quantity' => 2]);
        $this->postJson('/change-cart', ['id' => $product->id, 'quantity' => -3]);
        $this->get('/cart')->assertOk();

        $variant = Products::create($product->only('name', 'code', 'category_id', 'price_id') + ['parent_id' => $product->id, 'age' => 'M', 'stock' => 3, 'status' => 1]);
        $this->actingAs($this->admin(), 'admin')->post(route('admin.products.update', $product->id), ['name' => 'X', 'code' => 'X1', 'category' => $product->category_id, 'sale_price' => '12,50', 'stock' => 2, 'status' => 0])->assertSessionHasNoErrors();
        $this->assertSame([0, 'X'], [$variant->refresh()->status, $variant->name]);
        $this->assertEquals(12.5, $product->refresh()->price->sale_price);
        $this->flushSession();
        $this->postJson('/add-to-cart', ['id' => $variant->id, 'quantity' => 1])->assertJson(['quantity' => 0]);
        $this->get(route('product', $variant->id))->assertRedirect(route('products'));
    }

    public function test_only_buyers_review_and_reviews_wait_for_approval(): void
    {
        $user = $this->user('a@example.com');
        $product = $this->product();
        $this->actingAs($user)->post(route('addReviewPost', $product->id), ['rating' => 5, 'comment' => 'İyi']);
        $this->assertDatabaseCount('reviews', 0);

        $this->checkout([$product->id => 1], ['payment_method' => 'cod']);
        $booking = $this->lastOrder();
        $this->operate($booking, 'ship', ['carrier_id' => 'none']);
        $this->operate($booking, 'deliver');
        $this->actingAs($user)->post(route('addReviewPost', $product->id), ['rating' => 5, 'comment' => 'Çok beğendim']);
        $this->assertDatabaseCount('reviews', 1);
        $this->get(route('product', $product->id))->assertDontSee('Çok beğendim');
        $this->actingAs($this->admin(), 'admin')->post(route('admin.reviews.operate', 1), ['operation' => 'verified']);
        $this->get(route('product', $product->id))->assertSee('Çok beğendim');
    }

    private function user(string $email): User
    {
        return User::create(['name' => 'Ayşe Yılmaz', 'email' => $email, 'password' => 'secret123']);
    }
}
