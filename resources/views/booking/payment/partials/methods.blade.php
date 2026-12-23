<section class="checkout-card">
    <header>
        <span aria-hidden="true">4</span>
        <div>
            <h2>{{ __('Ödeme Yöntemi') }}</h2>
        </div>
    </header>
    @forelse ($gateways as $key => $gateway)
        <label class="payment-method">
            <input type="radio" name="payment_method" value="{{ $key }}" data-fee="{{ $gateway->fee() }}" @checked(old('payment_method', array_key_first($gateways)) === $key) required>
            <span>
                <b>{{ $gateway->title() }}</b>
                <small>{{ $gateway->description() }}</small>
            </span>
            <i class="mdi {{ ['iyzico' => 'mdi-credit-card-outline', 'bank' => 'mdi-bank', 'cod' => 'mdi-cash'][$key] ?? 'mdi-cash' }}" aria-hidden="true"></i>
        </label>
    @empty
        <div class="no-payment">
            <i class="mdi mdi-credit-card-off" aria-hidden="true"></i>
            <div>
                <b>{{ __('Şu anda çevrimiçi sipariş alınamıyor') }}</b>
                @auth('admin')
                    <p>{{ __('Açık ve bilgileri tamamlanmış bir ödeme yöntemi yok. Bu notu yalnızca yönetici olarak siz görüyorsunuz.') }}</p>
                    <a class="btn primary-button" href="{{ route('admin.settings', 'odeme') }}">{{ __('Ödeme Ayarlarını Aç') }}</a>
                @else
                    <p>{{ __('Siparişiniz için bizimle iletişime geçebilirsiniz.') }}</p>
                    <a class="btn secondary-button" href="{{ route('contact') }}">{{ __('İletişim') }}</a>
                @endauth
            </div>
        </div>
    @endforelse
</section>

<section class="checkout-card">
    <label class="w-100">{{ __('Sipariş notu (isteğe bağlı)') }}
        <textarea name="note" class="form-control mt-2" maxlength="500">{{ old('note') }}</textarea>
    </label>
</section>
