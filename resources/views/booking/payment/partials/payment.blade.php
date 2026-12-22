<div class="cart-payment cart-payment-sticky">
    <div class="cart-payment-header">
        <h5>{{ __('Ödenecek Tutar') }}</h5>
        <h4><span id="grand-total" data-base="{{ $cart->total() + $cart->cargoPrice() }}">{{ money($cart->total() + $cart->cargoPrice()) }}</span> ₺</h4>
    </div>

    <div class="cart-payment-details">
        <ul>
            @foreach ($lines as $line)
                <li>{{ $line['product']->name }}@if ($line['product']->variant_text) ({{ $line['product']->variant_text }})@endif
                    <span>{{ money($line['price']) }} ₺ x {{ $line['quantity'] }}</span>
                </li>
            @endforeach

            <li class="mt2">{{ __("Kargo") }}
                <span>{{ $cart->freeCargo() ? __("Bedava") : money($cart->cargoPrice()).' ₺' }}</span>
            </li>
            <li id="fee-line" hidden>{{ __("Hizmet bedeli") }}
                <span></span>
            </li>
        </ul>
    </div>

    <div class="cart-payment-footer">
        <label class="font-small mb-3">
            <input type="checkbox" name="contract" value="1" required @checked(old('contract'))>
            <a class="contract-link" href="{{ route('seo', 'on-bilgilendirme-formu') }}" target="_blank">{{ __('Ön Bilgilendirme Formu') }}</a> {{ __('ve') }}
            <a class="contract-link" href="{{ route('seo', 'mesafeli-satis-sozlesmesi') }}" target="_blank">{{ __('Mesafeli Satış Sözleşmesi') }}</a>{{ __("'ni okudum, onaylıyorum.") }}
        </label>
        <button type="submit" class="btn primary-button w-100" @disabled(! $gateways)>{{ __("Siparişi Tamamla") }}</button>
    </div>
</div>
