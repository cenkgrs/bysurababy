@if ($products->isEmpty())
    <div class="row">
        <div class="col-lg-12 text-center">
            <h4 class="color-primary">{{ __("Aradığınız kriterlerde ürün bulunamadı") }}</h4>
        </div>
    </div>
@endif

<div class="row products">
    @foreach ($products as $product)
        <div class="col-lg-4 col-6">
            @include('products.partials.card')
        </div>
    @endforeach
</div>

<div class="mt2">{{ $products->links() }}</div>
