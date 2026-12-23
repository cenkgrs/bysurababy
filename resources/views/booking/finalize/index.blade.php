@extends('index')

@section('content')

    @include('booking.steps', ['step' => 2])

    <div class="order-success">
        <i class="mdi mdi-check" aria-hidden="true"></i>
        <p>
            {{ $booking->status === \App\Models\Bookings::AWAITING_PAYMENT ? __('Siparişinizi aldık, ödemeniz ulaşınca hazırlamaya başlayacağız.') : __('Siparişiniz tamamlanmıştır.') }}
        </p>
        <p>{{ __('Sipariş Numaranız') }}: <b class="color-primary">{{ $booking->order_no }}</b></p>
        <a class="btn primary-button" href="{{ $booking->public_url }}">{{ __('Siparişi Takip Et') }}</a>
    </div>

    @include('user.order_detail.partials.body')

    <script>
        Store.events.push(['purchase', {!! json_encode(['transaction_id' => $booking->order_no, 'value' => $booking->grand_total, 'shipping' => $booking->cargo_price, 'items' => $booking->booking_items->map(fn ($i) => ['item_id' => (string) $i->product_id, 'item_name' => $i->name, 'price' => $i->unit_price, 'quantity' => $i->quantity])->values()], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}]);
    </script>

@endsection
