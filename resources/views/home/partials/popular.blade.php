@if ($popular_products->isNotEmpty())
<div class="home-section">
    @include('home.partials.section_head', ['text' => __('En Çok Satan Ürünler')])
    <div class="row products">
        @foreach ($popular_products as $product)
            <div class="col-lg-3 col-6">
                @include('products.partials.card')
            </div>
        @endforeach
    </div>
</div>
@endif
