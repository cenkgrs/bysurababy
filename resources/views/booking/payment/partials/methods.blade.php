<div class="col-lg-12 mb2">
    <h5>{{ __('Ödeme Yöntemi') }}</h5>

    @forelse ($gateways as $key => $gateway)
        <label class="payment-method">
            <input type="radio" name="payment_method" value="{{ $key }}" data-fee="{{ $gateway->fee() }}" @checked(old('payment_method', array_key_first($gateways)) === $key) required>
            <span>
                <b>{{ $gateway->title() }}</b>
                <small>{{ $gateway->description() }}</small>
            </span>
        </label>
    @empty
        <div class="alert alert-warning">{{ __('Şu anda çevrimiçi sipariş alınamıyor. Lütfen bizimle iletişime geçin.') }}</div>
    @endforelse

    <div class="payment-address mt-3">
        <label class="w-100 font-small">{{ __('Sipariş notu (isteğe bağlı)') }}
            <textarea name="note" class="form-control mt-2" maxlength="500">{{ old('note') }}</textarea>
        </label>
    </div>
</div>
