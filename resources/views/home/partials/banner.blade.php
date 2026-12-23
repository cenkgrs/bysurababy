{{-- Tek banner: görsel ve isteğe bağlı yazılar. Düğme ayrı bağlantı değildir, bannerın tamamı tıklanır. --}}
@php($tag = $banner->link ? 'a' : 'div')
<{{ $tag }} class="banner {{ $banner->has_text ? 'banner-'.$banner->text_style : '' }}" @if ($banner->link) href="{{ $banner->link }}" @if (! $banner->has_text) aria-label="{{ $banner->title }}" @endif @endif>
    <img src="{{ $banner->image_url }}" alt="{{ $banner->has_text ? '' : $banner->title }}" @if ($lazy ?? true) loading="lazy" @endif>
    @if ($banner->has_text)
        <span class="banner-text">
            @if ($banner->title)<strong>{{ $banner->title }}</strong>@endif
            @if ($banner->subtitle)<span>{{ $banner->subtitle }}</span>@endif
            @if ($banner->button)<span class="btn primary-button">{{ $banner->button }}</span>@endif
        </span>
    @endif
</{{ $tag }}>
