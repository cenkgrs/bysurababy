<?php

namespace App\Http\Controllers;

use App\Models\Products;
use App\Models\SalesWith;
use App\Services\Analytics;
use App\Services\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function cart()
    {
        if ($redirect = $this->resumePendingPayment()) {
            return $redirect;
        }

        $lines = $this->cart->lines();
        $main = $lines->map(fn ($l) => $l['product']->parent_id ?: $l['product']->id)->values();
        $relatives = SalesWith::whereIn('product_id', $main)->whereNotIn('relative_id', $main)->orderBy('rating')->pluck('relative_id')->unique();

        return view('booking.cart.index', [
            'lines' => $lines,
            'cart' => $this->cart,
            'changed' => session()->pull('cart_changed', false),
            'relatives' => $relatives->isEmpty() ? collect() : Products::listed()->whereIn('id', $relatives)->take(4)->get(),
            'title' => __('Sepetim'),
            'breadcrumbs' => $this->breadcrumbs([__('Sepetim') => route('cart')]),
        ]);
    }

    public function addToCart(Request $request, Analytics $analytics)
    {
        $input = $request->validate(['id' => 'required|integer', 'quantity' => 'nullable|integer|min:1|max:'.Cart::MAX]);
        $wanted = ($this->cart->quantities()[$input['id']] ?? 0) + ($input['quantity'] ?? 1);
        $quantity = $this->cart->add((int) $input['id'], (int) ($input['quantity'] ?? 1));

        if ($quantity < 1) {
            return $this->state(false, 'Bu ürün şu anda stokta yok');
        }

        $analytics->track($request, 'cart', (int) $input['id']);

        return $this->state(true, $quantity < $wanted ? "Stokta $quantity adet var, sepetiniz buna göre güncellendi" : 'Ürün Sepetinize Eklendi');
    }

    public function changeProductQuantity(Request $request)
    {
        $input = $request->validate(['id' => 'required|integer', 'quantity' => 'required|integer|min:1|max:'.Cart::MAX]);
        $quantity = $this->cart->set((int) $input['id'], (int) $input['quantity']);

        return $this->state(true, $quantity < $input['quantity'] ? "Bu üründen en fazla $quantity adet alabilirsiniz" : null) + ['line_quantity' => $quantity];
    }

    public function removeFromCart(Request $request)
    {
        $this->cart->set((int) $request->validate(['id' => 'required|integer'])['id'], 0);

        return $this->state(true);
    }

    private function state(bool $status, ?string $message = null): array
    {
        return [
            'status' => $status,
            'message' => $message,
            'quantity' => $this->cart->count(),
            'total_price' => money($this->cart->total()),
            'cargo' => $this->cart->freeCargo() ? __('Bedava') : money($this->cart->cargoPrice()).' ₺',
            'grand_total' => money($this->cart->total() + $this->cart->cargoPrice()),
        ];
    }
}
