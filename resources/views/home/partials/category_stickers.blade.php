@if ($category_stickers->isNotEmpty())
<div class="category-stickers">
    <div class="row">
        @foreach ($category_stickers as $category)
            <div class="col-lg-1 col-3">
                <a href="{{ route('category', $category->slug) }}">
                    <div class="category-sticker">
                        <img src="{{ $category->image_url }}" alt="">
                    </div>
                    <span>{{ $category->name }}</span>
                </a>
            </div>
        @endforeach
    </div>
</div>
@endif
