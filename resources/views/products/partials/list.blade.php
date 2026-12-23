@if ($products->isEmpty())
    <div class="empty-state">
        <i class="mdi mdi-magnify" aria-hidden="true"></i>
        <p>{{ __("Aradığınız kriterlerde ürün bulunamadı") }}</p>
        <a class="btn primary-button" href="{{ route('products') }}">{{ __('Tüm Ürünler') }}</a>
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
