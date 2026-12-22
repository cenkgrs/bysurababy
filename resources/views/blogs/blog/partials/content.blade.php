<article>
    <div class="blog-header mt2 mb-4">
        <h1 class="h4 color-primary">{{ $blog->title }}</h1>
    </div>
    <div class="blog-body rich-text">
        @if ($blog->image_url)
            <img class="blog-cover" src="{{ $blog->image_url }}" alt="">
        @endif
        {!! $blog->text !!}
    </div>
</article>
