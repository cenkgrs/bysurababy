@if ($relatives->isNotEmpty())
    <h2 class="section-title">{{ __('Birlikte Alabileceğiniz Ürünler') }}</h2>

    <div class="row mt2">
        @foreach ($relatives as $product)
            <div class="col-lg-3 col-6">
                @include('products.partials.card')
            </div>
        @endforeach
    </div>
@endif
