@if ($last_products->isNotEmpty())
<div class="home-section">
    @include('home.partials.section_head', ['text' => __('En Son Eklenen Ürünler'), 'link' => route('products')])
    <div class="row products">
        @foreach ($last_products as $product)
            <div class="col-lg-3 col-6">
                @include('products.partials.card')
            </div>
        @endforeach
    </div>
</div>
@endif
