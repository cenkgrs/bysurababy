@php
    // Aynı renkteki seçenekler beden, farklı renklerin ilki (varsa aynı beden) renk bağlantısı olur.
    $colors = $variants->filter(fn ($v) => $v->color)->groupBy('color')
        ->map(fn ($group) => $group->firstWhere('age', $product->age) ?? $group->sortByDesc('stock')->first());
    $sizes = $variants->filter(fn ($v) => $v->age && $v->color === $product->color)->unique('age');
@endphp
<div class="product-head">
    <div>
        <small>{{ $product->sub_category?->name ?? $product->category?->name }}</small>
        <h1 class="product-title">{{ $product->name }}</h1>
        @if ($reviews->isNotEmpty())
            <a class="product-rating" href="#degerlendirmeler">@include('partials.stars', ['rating' => $reviews->avg('rating')]) {{ number_format($reviews->avg('rating'), 1, ',') }} <span>({{ $reviews->count() }} {{ __('değerlendirme') }})</span></a>
        @endif
    </div>
    @if ($favorite)
        <i class="mdi mdi-heart remove-favorite favorite-icon color-primary" role="button" aria-label="{{ __('Favorilerden kaldır') }}" data-id="{{ $favorite->id }}" data-product="{{ $main->id }}"></i>
    @else
        <i class="mdi mdi-heart-outline add-favorite favorite-icon color-primary" role="button" aria-label="{{ __('Favorilere ekle') }}" data-id="{{ $main->id }}" data-product="{{ $main->id }}"></i>
    @endif
</div>

<div class="product-price">
    {{ money($product->price->sale_price) }} ₺
    @if ($product->price->list_price)
        <del class="list-price">{{ money($product->price->list_price) }} ₺</del>
    @endif
</div>

@if ($main->short_description)
    <p>{{ $main->short_description }}</p>
@endif

@if ($colors->isNotEmpty())
    <div class="product-option">
        <h2>{{ __('Renk') }}: <span>{{ config("store.colors.{$product->color}.0", '-') }}</span></h2>
        <div class="product-colors">
            @foreach ($colors as $color => $variant)
                <a href="{{ route('product', $variant->id) }}">
                    @include('partials.color', ['class' => $color === $product->color && $colors->count() > 1 ? 'active' : ''])
                </a>
            @endforeach
        </div>
    </div>
@endif

@if ($sizes->count() > 1)
    <div class="product-option">
        <h2>{{ setting('size_label') }}: <span>{{ $product->age }}</span></h2>
        <div class="size-options">
            @foreach ($sizes as $variant)
                <a href="{{ route('product', $variant->id) }}" class="{{ $variant->id === $product->id ? 'active' : '' }} {{ $variant->stock > 0 ? '' : 'sold-out' }}">{{ $variant->age }}</a>
            @endforeach
        </div>
    </div>
@endif

<div class="product-buy">
    @if ($product->stock > 0)
        <div class="counter">
            <span class="minus" role="button" aria-label="{{ __('Azalt') }}">-</span>
            <input id="product_count" type="text" inputmode="numeric" aria-label="{{ __('Adet') }}" value="1" data-max="{{ min($product->stock, \App\Services\Cart::MAX) }}"/>
            <span class="plus" role="button" aria-label="{{ __('Artır') }}">+</span>
        </div>
        <button class="btn primary-button add-product-button" data-id="{{ $product->id }}">
            <i class="fa fa-shopping-cart" aria-hidden="true"></i> {{ __('Sepete Ekle') }}
        </button>
    @else
        <button class="btn secondary-button" disabled>{{ __('Tükendi') }}</button>
    @endif
</div>

@if (setting('show_stock') && $product->stock > 0 && $product->stock <= 5)
    <p class="color-primary bolded">{{ __('Son :count ürün', ['count' => $product->stock]) }}</p>
@endif

<ul class="product-notes">
    <li><i class="mdi mdi-truck-outline" aria-hidden="true"></i> {{ __(':time içinde kargoda', ['time' => setting('cargo_time')]) }}@if (setting('cargo_free_limit') > 0), {{ __(':limit ₺ ve üzeri kargo bedava', ['limit' => money(setting('cargo_free_limit'))]) }}@endif</li>
    <li><i class="mdi mdi-refresh" aria-hidden="true"></i> {{ __(':days gün içinde iade', ['days' => setting('return_days')]) }}</li>
</ul>

<dl class="product-specs">
    <div><dt>{{ __('Ürün Kodu') }}</dt><dd>{{ $product->code }}</dd></div>
    @if ($product->age)
        <div><dt>{{ setting('size_label') }}</dt><dd>{{ $product->age }}</dd></div>
    @endif
    @if (setting('show_gender') && $product->gender_text)
        <div><dt>{{ __('Cinsiyet') }}</dt><dd>{{ $product->gender_text }}</dd></div>
    @endif
</dl>
