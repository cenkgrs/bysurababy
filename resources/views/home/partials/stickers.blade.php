@if ($stickers)
<div class="info-strip">
    @foreach ($stickers as $sticker)
        <div>
            <i class="{{ $sticker['icon'] }} background-{{ $sticker['background'] }}" aria-hidden="true"></i>
            <span>{{ $sticker['text'] }}</span>
        </div>
    @endforeach
</div>
@endif
