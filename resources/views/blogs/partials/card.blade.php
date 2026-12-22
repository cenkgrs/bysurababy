<div class="blog mt2">
    <div class="blog-header">
        <h5>{{ $blog->title }}</h5>
    </div>
    <div class="blog-body">
        @if ($blog->image_url)
            <a href="{{ route('blog', $blog->slug) }}"><img class="blog-image" src="{{ $blog->image_url }}" alt="" loading="lazy"></a>
        @endif
        <div class="blog-description">{{ $blog->description }}</div>
        <a class="color-primary" href="{{ route('blog', $blog->slug) }}">{{ __('Devamını Oku') }}</a>
    </div>
</div>
