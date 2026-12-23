{{-- Sipariş detayı ve "Siparişiniz Alındı" sayfasının ortak içeriği --}}
@php
    $billing = $booking->billing;
    $payment_state = match (true) {
        $booking->payment_status === 'paid' => ['good', __('Ödendi')],
        $booking->payment_status === 'refunded' => ['off', __('İade edildi')],
        $booking->payment_status === 'partial_refund' => ['off', __('Bir kısmı iade edildi')],
        in_array($booking->status, [5, 8]) => ['off', __('Ödeme alınmadı')],
        $booking->payment_method === 'cod' => ['wait', __('Teslimatta ödenecek')],
        default => ['wait', __('Ödeme bekleniyor')],
    };
@endphp
<div class="order-columns">
    <div>
        @include('booking.finalize.bank')

        @include('user.order_detail.partials.returns')

        @include('user.order_detail.partials.cargo')

        <section class="order-card">
            <h3><i class="mdi mdi-shopping" aria-hidden="true"></i> {{ __('Ürünler') }}</h3>
            @foreach ($booking->booking_items as $item)
                <div class="order-line">
                    <a href="{{ route('product', $item->product_id) }}"><img src="{{ $item->image_url }}" alt=""></a>
                    <div>
                        <a href="{{ route('product', $item->product_id) }}">{{ $item->name }}</a>
                        <small>{{ $item->variant }}{{ $item->variant ? ' · ' : '' }}{{ $item->quantity }} {{ __('adet') }}{{ $item->quantity > 1 ? ' x '.money($item->unit_price).' ₺' : '' }}</small>
                        @if ($item->refunded_quantity)
                            <span class="tag off">{{ $item->refunded_quantity }} {{ __('adet iade edildi') }}</span>
                        @endif
                    </div>
                    <b>{{ money($item->unit_price * $item->quantity) }} ₺</b>
                </div>
            @endforeach
        </section>
    </div>

    <div>
        <section class="order-card">
            <h3><i class="mdi mdi-credit-card-outline" aria-hidden="true"></i> {{ __('Ödeme') }} <span class="tag {{ $payment_state[0] }}">{{ $payment_state[1] }}</span></h3>
            <dl class="order-totals">
                <div><dt>{{ __('Yöntem') }}</dt><dd>{{ \App\Services\Payments\PaymentManager::label($booking->payment_method) }}</dd></div>
                <div><dt>{{ __('Ürün toplamı') }}</dt><dd>{{ money($booking->total_price) }} ₺</dd></div>
                <div><dt>{{ __('Kargo') }}</dt><dd>{{ $booking->cargo_price > 0 ? money($booking->cargo_price).' ₺' : __('Bedava') }}</dd></div>
                @if ($booking->payment_fee > 0)
                    <div><dt>{{ __('Hizmet bedeli') }}</dt><dd>{{ money($booking->payment_fee) }} ₺</dd></div>
                @endif
                <div class="total"><dt>{{ __('Toplam') }}</dt><dd>{{ money($booking->grand_total) }} ₺</dd></div>
                @if ($booking->refunded_total > 0)
                    <div><dt>{{ __('İade edilen') }}</dt><dd>-{{ money($booking->refunded_total) }} ₺</dd></div>
                @endif
            </dl>
        </section>

        @if ($booking->invoice?->state === 'issued' && $booking->invoice->viewable)
            <section class="order-card">
                <h3><i class="mdi mdi-receipt" aria-hidden="true"></i> {{ __('Fatura') }}</h3>
                <p>{{ $booking->invoice->number }} <small>{{ $booking->invoice->issued_at->format('d.m.Y') }}</small></p>
                <a class="btn btn-outline-primary btn-sm" href="{{ $booking->invoice->public_url }}" target="_blank" rel="noopener">{{ __('Faturayı aç') }}</a>
            </section>
        @endif

        <section class="order-card">
            <h3><i class="mdi mdi-map-marker-outline" aria-hidden="true"></i> {{ __('Teslimat Bilgileri') }}</h3>
            <address>
                <b>{{ $booking->ship_name }} {{ $booking->ship_surname }}</b><br>
                {{ $booking->ship_address }}<br>
                {{ $booking->ship_zip_no }} {{ $booking->ship_district }} / {{ $booking->ship_city }}<br>
                {{ $booking->ship_phone }}
            </address>
            @if ($billing)
                <h4>{{ __('Fatura') }}</h4>
                <address>
                    {{ $billing->type === 'company' ? $billing->firm_name : $billing->name.' '.$billing->surname }}<br>
                    @if ($billing->type === 'company')
                        {{ $billing->tax_authority }} / {{ $billing->tax_no }}<br>
                    @endif
                    @if ($billing->address === $booking->ship_address && $billing->city === $booking->ship_city)
                        {{ __('Teslimat adresiyle aynı') }}
                    @else
                        {{ $billing->address }}, {{ $billing->zip_no }} {{ $billing->district }} / {{ $billing->city }}
                    @endif
                </address>
            @endif
        </section>

        <p class="order-help">{{ __('Siparişinizle ilgili sorunuz mu var?') }} <a href="{{ route('contact') }}">{{ __('Bize yazın') }}</a></p>
    </div>
</div>
