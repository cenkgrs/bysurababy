<div class="cart-payment">
    <div class="cart-payment-header">
        <h5>{{ __('Ödenecek Tutar') }}</h5>
        <h4><span id="cart-grand-total">{{ money($cart->total() + $cart->cargoPrice()) }}</span> ₺</h4>
    </div>

    <div class="cart-payment-details">
        <ul>
            <li>
                {{ __("Ürünler") }}
                <span><b id="cart-total-payment" class="fw-normal">{{ money($cart->total()) }}</b> ₺</span>
            </li>
            <li>
                {{ __("Kargo") }}
                <span id="cart-cargo">{{ $cart->freeCargo() ? __("Bedava") : money($cart->cargoPrice()).' ₺' }}</span>
            </li>
        </ul>
        @if (! $cart->freeCargo() && setting('cargo_free_limit') > 0)
            <p class="font-small color-primary" id="cart-free-hint">{{ __(':limit ₺ ve üzeri kargo bedava', ['limit' => money(setting('cargo_free_limit'))]) }}</p>
        @endif
    </div>

    <div class="cart-payment-footer">
        <a class="btn primary-button" href="{{ route('booking') }}">{{ __("Ödemeye Geç") }}</a>
    </div>
</div>
