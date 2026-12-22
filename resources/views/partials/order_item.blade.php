<div class="cart-product">
    <div class="row">
        <div class="col-lg-2 col-3">
            <div class="cart-product-image">
                <img src="{{ $item->image_url }}" alt="">
            </div>
        </div>
        <div class="col-lg-6 col-9">
            <div class="cart-product-title">
                <a href="{{ route('product', $item->product_id) }}">{{ $item->name }}</a>
            </div>
            <div class="cart-product-category">
                {{ $item->variant }}
            </div>
            <div class="cart-product-price">
                <h5>{{ money($item->unit_price) }} ₺</h5>
            </div>
        </div>
        <div class="col-lg-4 col-12 text-lg-end">
            <div class="cart-product-count">
                {{ $item->quantity }} {{ __('Adet') }}
                @if ($item->refunded_quantity) <small>({{ $item->refunded_quantity }} {{ __('iade') }})</small> @endif
            </div>
        </div>
    </div>
</div>
