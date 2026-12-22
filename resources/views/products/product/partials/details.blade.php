@php
    // Aynı renkteki seçenekler beden, farklı renklerin ilki (varsa aynı beden) renk bağlantısı olur.
    $colors = $variants->filter(fn ($v) => $v->color)->groupBy('color')
        ->map(fn ($group) => $group->firstWhere('age', $product->age) ?? $group->sortByDesc('stock')->first());
    $sizes = $variants->filter(fn ($v) => $v->age && $v->color === $product->color)->unique('age');
@endphp
<div class="row">
    <div class="col-lg-6 col-10">
        <small class="color-muted bolded">{{ $product->sub_category?->name ?? $product->category?->name }}</small>
        <h1 class="h4 product-title">{{ $product->name }}</h1>

        <div class="product-price">
            @if ($product->price->list_price)
                <del class="list-price">{{ money($product->price->list_price) }} TL</del>
            @endif
            {{ money($product->price->sale_price) }} TL
        </div>
    </div>

    <div class="col-lg-6 col-2">
        @if ($favorite)
            <i class="mdi mdi-heart remove-favorite favorite-icon color-primary" role="button" aria-label="{{ __('Favorilerden kaldır') }}" data-id="{{ $favorite->id }}" data-product="{{ $main->id }}"></i>
        @else
            <i class="mdi mdi-heart-outline add-favorite favorite-icon color-primary" role="button" aria-label="{{ __('Favorilere ekle') }}" data-id="{{ $main->id }}" data-product="{{ $main->id }}"></i>
        @endif
    </div>
</div>

@if ($main->short_description)
    <p class="mt-3">{{ $main->short_description }}</p>
@endif

<div class="row mt2">
    <div class="col-lg-4 col-6">
        <h5>{{ __('Ürün Kodu') }}</h5>
        <p>{{ $product->code }}</p>
    </div>
    @if ($product->age)
        <div class="col-lg-4 col-6">
            <h5>{{ setting('size_label') }}</h5>
            <p>{{ $product->age }}</p>
        </div>
    @endif
    @if (setting('show_gender') && $product->gender_text)
        <div class="col-lg-4 col-6">
            <h5>{{ __('Cinsiyet') }}</h5>
            <p>{{ $product->gender_text }}</p>
        </div>
    @endif
</div>

@if ($sizes->count() > 1)
    <div class="mt-3">
        <h5>{{ setting('size_label') }} {{ __('Seçenekleri') }}</h5>
        <div class="size-options">
            @foreach ($sizes as $variant)
                <a href="{{ route('product', $variant->id) }}" class="{{ $variant->id === $product->id ? 'active' : '' }} {{ $variant->stock > 0 ? '' : 'sold-out' }}">{{ $variant->age }}</a>
            @endforeach
        </div>
    </div>
@endif

<div class="row mt2">
    <div class="col-lg-6 col-12">
        @if ($colors->isNotEmpty())
            <h5>{{ __('Renk Seçenekleri') }}</h5>
            <div class="product-colors">
                @foreach ($colors as $color => $variant)
                    <a href="{{ route('product', $variant->id) }}">
                        @include('partials.color', ['class' => $color === $product->color && $colors->count() > 1 ? 'active' : ''])
                    </a>
                @endforeach
            </div>
        @endif
    </div>
    <div class="col-lg-6 col-12 pl0" style="display: contents">
        @if ($product->stock > 0)
            <div class="counter">
                <span class="minus" role="button" aria-label="{{ __('Azalt') }}">-</span>
                <input id="product_count" type="text" inputmode="numeric" aria-label="{{ __('Adet') }}" value="1" data-max="{{ min($product->stock, \App\Services\Cart::MAX) }}"/>
                <span class="plus" role="button" aria-label="{{ __('Artır') }}">+</span>
            </div>
            <div class="product-add">
                <button class="btn primary-button add-product-button" data-id="{{ $product->id }}">
                    <i class="fa fa-cart-plus mr1"></i>
                    {{ __('Sepete Ekle') }}
                </button>
            </div>
        @else
            <div class="product-add">
                <button class="btn secondary-button" disabled>{{ __('Tükendi') }}</button>
            </div>
        @endif
    </div>
</div>

@if (setting('show_stock') && $product->stock > 0 && $product->stock <= 5)
    <p class="mt-3 color-primary bolded">{{ __('Son :count ürün', ['count' => $product->stock]) }}</p>
@endif
