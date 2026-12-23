@if ($banners->isNotEmpty())
<div class="banner-grid {{ $class }} home-section">
    @foreach ($banners as $banner)
        @include('home.partials.banner')
    @endforeach
</div>
@endif
