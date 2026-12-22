<div class="cart-products">
    @foreach ($lines as $id => $line)
        <div class="cart-product">
            <div class="row">
                <div class="col-lg-2 col-4">
                    <div class="cart-product-image">
                        <img src="{{ $line['product']->image_url }}" alt="">
                    </div>
                </div>
                <div class="col-lg-8 col-8">
                    <div class="cart-product-details">
                        <div class="cart-product-title">
                            <a href="{{ route('product', $id) }}">
                                {{ $line['product']->name }}
                            </a>
                        </div>
                        <div class="cart-product-category">
                            {{ collect([$line['product']->category?->name, $line['product']->variant_text])->filter()->implode(' · ') }}
                        </div>
                        <div class="cart-product-price">
                            <h5>{{ money($line['price']) }} ₺</h5>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-12">
                    <div class="cart-product-count">
                        <div class="counter">
                            <span class="cart-counter-button" role="button" aria-label="{{ __('Azalt') }}" data-type="minus" data-product-id="{{ $id }}">-</span>
                            <input class="product_count" data-product-id="{{ $id }}" type="text" aria-label="{{ __('Adet') }}" value="{{ $line['quantity'] }}" readonly/>
                            <span class="cart-counter-button" role="button" aria-label="{{ __('Artır') }}" data-type="plus" data-product-id="{{ $id }}">+</span>
                        </div>

                        <button class="btn btn-sm link-button color-primary p-0 mt-3 bolded removeProduct" data-product-id="{{ $id }}">{{ __('Ürünü Kaldır') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
