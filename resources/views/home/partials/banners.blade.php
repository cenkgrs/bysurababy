@if ($banners->isNotEmpty())
<div id="home-carousel" class="carousel slide carousel-fade home-carousel" data-bs-ride="carousel" data-bs-interval="6000">
    <div class="carousel-inner">
        @foreach ($banners as $key => $banner)
            <div class="carousel-item {{ $key == 0 ? 'active' : '' }}">
                @include('home.partials.banner', ['lazy' => $key > 0])
            </div>
        @endforeach
    </div>
    @if ($banners->count() > 1)
        <div class="carousel-indicators">
            @foreach ($banners as $key => $banner)
                <button type="button" data-bs-target="#home-carousel" data-bs-slide-to="{{ $key }}" class="{{ $key == 0 ? 'active' : '' }}" aria-label="{{ __('Banner') }} {{ $key + 1 }}"></button>
            @endforeach
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#home-carousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">{{ __('Önceki') }}</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#home-carousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">{{ __('Sonraki') }}</span>
        </button>
    @endif
</div>
@endif
