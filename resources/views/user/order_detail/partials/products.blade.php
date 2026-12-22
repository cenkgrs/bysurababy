<div class="order mt2">
    <div class="order-header">
        <h6 class="mt-2">{{ __('Ürünler') }}</h6>
    </div>
    <div class="order-body">
        <div class="cart-products">
            @foreach ($booking->booking_items as $item)
                @include('partials.order_item')
            @endforeach
        </div>
    </div>
</div>
