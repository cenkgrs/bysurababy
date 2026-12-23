@if ($similar_products->isNotEmpty())
    <h2 class="section-title">{{ __('Benzer Ürünler') }}</h2>

    <div class="row mt2">
        @foreach ($similar_products as $product)
            <div class="col-lg-3 col-6">
                @include('products.partials.card')
            </div>
        @endforeach
    </div>
@endif
