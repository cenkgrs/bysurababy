@php
    $simple = $product->colors->isEmpty();
    $photos = $product->color_photos;
@endphp
<div class="product" data-href="{{ route('product', $product->id) }}">
    <div class="product-image">
        <a href="{{ route('product', $product->id) }}">
            @foreach ($photos as $photo)
                @if ($loop->first)
                    <img class="shown" src="{{ $photo->image_url }}" alt="{{ $product->name }}" loading="lazy" data-color="{{ $photo->color }}" data-url="{{ route('product', $photo->id) }}">
                @else
                    {{-- Diğer renkler ancak kartın üzerine gelinince yüklenir. --}}
                    <img data-src="{{ $photo->image_url }}" alt="" data-color="{{ $photo->color }}" data-url="{{ route('product', $photo->id) }}">
                @endif
            @endforeach
        </a>
        @if ($photos->count() > 1)
            <div class="photo-steps" aria-hidden="true">@foreach ($photos as $photo)<i class="{{ $loop->first ? 'on' : '' }}"></i>@endforeach</div>
        @endif
        @if (! $product->in_stock)
            <span class="product-badge muted">{{ __('Tükendi') }}</span>
        @elseif ($product->price->list_price > $product->price->sale_price)
            <span class="product-badge">%{{ round((1 - $product->price->sale_price / $product->price->list_price) * 100) }}</span>
        @endif
    </div>
    <div class="product-title">
        {{ $product->name }}
    </div>
    <div class="product-attributes">
        <div class="product-colors">
            @foreach ($product->color_keys->take(5) as $color)
                @include('partials.color')
            @endforeach
        </div>
        <div class="product-age">
            {{ $product->size_text }}
        </div>
    </div>
    <div class="product-summary">
        <div class="product-price">
            {{ money($product->price->sale_price) }} ₺
            @if ($product->price->list_price)
                <del class="list-price">{{ money($product->price->list_price) }} ₺</del>
            @endif
        </div>
        @isset($favorite)
            <div class="row">
                <div class="col-lg-6">
                    <div class="btn secondary-button w-100 remove-favorite" role="button" data-id="{{ $favorite->id }}" data-card="1">
                        {{ __("Kaldır") }}
                    </div>
                </div>
                <div class="col-lg-6">
        @endisset
        @if (! $product->in_stock)
            <div class="btn sale-button primary-button disabled">{{ __("Tükendi") }}</div>
        @elseif ($simple)
            <div class="btn sale-button primary-button add-product-button-card" role="button" data-id="{{ $product->id }}">{{ __("Sepete Ekle") }}</div>
        @else
            <div class="btn sale-button secondary-button">{{ __("Seçenekler") }}</div>
        @endif
        @isset($favorite)
                </div>
            </div>
        @endisset
    </div>
</div>
