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
            <div class="free-cargo" id="cart-free-hint" data-limit="{{ (float) setting('cargo_free_limit') }}">
                <p>{{ __('Ücretsiz kargo için kalan') }}: <b>{{ money(setting('cargo_free_limit') - $cart->total()) }} ₺</b></p>
                <span><i style="width: {{ min(100, round($cart->total() / setting('cargo_free_limit') * 100)) }}%"></i></span>
            </div>
        @endif
    </div>

    <div class="cart-payment-footer">
        <a class="btn primary-button" href="{{ route('booking') }}">{{ __("Ödemeye Geç") }}</a>
    </div>
</div>
