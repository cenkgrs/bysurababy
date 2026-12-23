<article>
    <div class="blog-title">
        <h1 class="page-title">{{ $blog->title }}</h1>
    </div>
    <div class="blog-body rich-text">
        @if ($blog->image_url)
            <img class="blog-cover" src="{{ $blog->image_url }}" alt="">
        @endif
        {!! $blog->text !!}
    </div>
</article>
