@if ($banners->isNotEmpty())
<div id="home-carousel" class="carousel slide mb5 home-carousel" data-bs-ride="carousel">
    <div class="carousel-inner">
        @foreach ($banners as $key => $banner)
            <div class="carousel-item {{ $key == 0 ? 'active' : '' }}">
                @if ($banner->link)<a href="{{ $banner->link }}">@endif
                    <img class="d-block w-100" src="{{ $banner->image_url }}" alt="{{ $banner->title }}">
                @if ($banner->link)</a>@endif
            </div>
        @endforeach
    </div>
    @if ($banners->count() > 1)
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
