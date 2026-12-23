@extends('index')

@section('content')
    @include('booking.steps', ['step' => 1])

    <form action="{{ route('booking.store') }}" method="post" id="booking-form">
        @csrf
        <input type="hidden" name="cart_total" value="{{ $cart->total() }}">

        <div class="row">
            <div class="col-lg-8 checkout-cards">

                @include('booking.payment.partials.contact')

                @include('booking.payment.partials.address')

                @include('booking.payment.partials.billing')

                @include('booking.payment.partials.methods')

            </div>
            <div class="col-lg-4">
                @include('booking.payment.partials.payment')
            </div>
        </div>

    </form>

    <script>
        Store.events.push(['begin_checkout', {!! json_encode(['value' => $cart->total(), 'items' => $lines->map(fn ($l, $id) => ['item_id' => (string) $id, 'item_name' => $l['product']->name, 'price' => $l['price'], 'quantity' => $l['quantity']])->values()], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}]);
    </script>

@endsection
