@if ($popular_products->isNotEmpty())
<div class="popular-products mt2 text-center">

    <h2 class="h5 color-primary mb2">{{ __('En Çok Satan Ürünler') }}</h2>
    <div class="row products">
        @foreach ($popular_products as $product)
            <div class="col-lg-3 col-6">
                @include('products.partials.card')
            </div>
        @endforeach
    </div>
</div>
@endif
