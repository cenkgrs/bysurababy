@if ($category_stickers->isNotEmpty())
<div class="category-stickers home-section">
    @foreach ($category_stickers as $category)
        <a href="{{ route('category', $category->slug) }}">
            <span class="category-sticker"><img src="{{ $category->image_url }}" alt=""></span>
            <span>{{ $category->name }}</span>
        </a>
    @endforeach
</div>
@endif
