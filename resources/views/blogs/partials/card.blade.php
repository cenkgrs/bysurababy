<a class="blog" href="{{ route('blog', $blog->slug) }}">
    @if ($blog->image_url)
        <img class="blog-image" src="{{ $blog->image_url }}" alt="" loading="lazy">
    @endif
    <span class="blog-body">
        <h3>{{ $blog->title }}</h3>
        <span class="blog-description">{{ $blog->description }}</span>
        <span class="blog-more">{{ __('Devamını Oku') }} <i class="fa fa-angle-right" aria-hidden="true"></i></span>
    </span>
</a>
