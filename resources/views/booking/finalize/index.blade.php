@extends('index')

@section('content')

    <div class="row mt2">
        <div class="col-lg-12">
            <p>
                {{ $booking->status === \App\Models\Bookings::AWAITING_PAYMENT ? __('Siparişinizi aldık, ödemeniz ulaşınca hazırlamaya başlayacağız.') : __('Siparişiniz tamamlanmıştır.') }}
                {{ __('Siparişinizi') }} <a class="color-primary" href="{{ $booking->public_url }}"><b>{{ __('buraya') }}</b></a> {{ __('tıklayarak takip edebilirsiniz.') }}
            </p>
            <p>
                {{ __('Sipariş Numaranız') }}: <b class="color-primary">{{ $booking->order_no }}</b>
            </p>
        </div>
    </div>

    @include('booking.finalize.bank')

    <div class="row mt2">
        <div class="col-lg-12">
            <h5 class="color-primary">{{ __('Fatura Bilgileriniz') }}</h5>

            <div class="form-panel table-responsive">
                <table class="table table-borderless mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Ad Soyad') }}</th>
                            <th>{{ __('Telefon') }}</th>
                            @if ($booking->billing->type === 'company')
                                <th>{{ __('Firma İsmi') }}</th>
                                <th>{{ __('Vergi Dairesi / No') }}</th>
                            @endif
                            <th>{{ __('Adres') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{ $booking->billing->name }} {{ $booking->billing->surname }}</td>
                            <td>{{ $booking->billing->phone }}</td>
                            @if ($booking->billing->type === 'company')
                                <td>{{ $booking->billing->firm_name }}</td>
                                <td>{{ $booking->billing->tax_authority }} / {{ $booking->billing->tax_no }}</td>
                            @endif
                            <td>{{ $booking->billing->address }}, {{ $booking->billing->zip_no }} {{ $booking->billing->district }} / {{ $booking->billing->city }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row mt2">
        <div class="col-lg-12">
            <h5 class="color-primary">{{ __('Ürünleriniz') }}</h5>
            <div class="cart-products">
                @foreach ($booking->booking_items as $item)
                    @include('partials.order_item')
                @endforeach
            </div>
            <p class="text-end">{{ __('Kargo') }}: {{ $booking->cargo_price > 0 ? money($booking->cargo_price).' ₺' : __('Bedava') }}
                @if ($booking->payment_fee > 0) · {{ __('Hizmet bedeli') }}: {{ money($booking->payment_fee) }} ₺ @endif
                · <b class="color-primary">{{ __('Toplam') }}: {{ money($booking->grand_total) }} ₺</b></p>
        </div>
    </div>

    <script>
        Store.events.push(['purchase', {!! json_encode(['transaction_id' => $booking->order_no, 'value' => $booking->grand_total, 'shipping' => $booking->cargo_price, 'items' => $booking->booking_items->map(fn ($i) => ['item_id' => (string) $i->product_id, 'item_name' => $i->name, 'price' => $i->unit_price, 'quantity' => $i->quantity])->values()], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}]);
    </script>

@endsection
