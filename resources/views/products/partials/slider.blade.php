{{-- Yana kaydırılan ürün listesi. $text: başlık --}}
@if ($products->isNotEmpty())
<div class="product-slider home-section">
    <div class="section-head">
        <h2>{{ $text }}</h2>
        <div class="slider-arrows" hidden>
            <button type="button" data-slide="-1" aria-label="{{ __('Önceki') }}"><i class="fa fa-angle-left" aria-hidden="true"></i></button>
            <button type="button" data-slide="1" aria-label="{{ __('Sonraki') }}"><i class="fa fa-angle-right" aria-hidden="true"></i></button>
        </div>
    </div>
    <div class="slider-track" tabindex="0" aria-label="{{ $text }}">
        @foreach ($products as $product)
            <div>@include('products.partials.card')</div>
        @endforeach
    </div>
</div>
@endif
