<div class="product-photo">
    <img id="product-photo" src="{{ $photos->first() }}" alt="{{ $product->name }}">
</div>
@if ($photos->count() > 1)
    <div class="product-thumbs">
        @foreach ($photos as $photo)
            <button type="button" class="{{ $loop->first ? 'active' : '' }}" data-photo="{{ $photo }}" aria-label="{{ __('Fotoğraf') }} {{ $loop->iteration }}"><img src="{{ $photo }}" alt=""></button>
        @endforeach
    </div>
@endif
