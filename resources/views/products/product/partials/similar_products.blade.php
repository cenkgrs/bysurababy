@if ($similar_products->isNotEmpty())
    <h3 class="title-main text-center">{{ __('Benzer Ürünler') }}</h3>

    <div class="row mt2">
        @foreach ($similar_products as $product)
            <div class="col-lg-3 col-6">
                @include('products.partials.card')
            </div>
        @endforeach
    </div>
@endif
