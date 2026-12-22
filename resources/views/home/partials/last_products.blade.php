@if ($last_products->isNotEmpty())
<div class="popular-products mt2 mb2 text-center">

    <h2 class="h5 color-primary mb2">{{ __('En Son Eklenen Ürünler') }}</h2>
    <div class="row products">
        @foreach ($last_products as $product)
            <div class="col-lg-3 col-6">
                @include('products.partials.card')
            </div>
        @endforeach
    </div>
</div>
@endif
