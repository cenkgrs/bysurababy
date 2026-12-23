@extends('index')

@section('content')

<div class="category-tiles">
    @foreach ($list as $category)
        <div class="category-tile">
            <a href="{{ route('category', $category->slug) }}">
                <img src="{{ $category->image_url }}" alt="" loading="lazy">
                <h2>{{ $category->name }}</h2>
            </a>
            <p>
                @foreach ($category->subCategories as $sub)
                    <a href="{{ route('products', ['sub_category' => $sub->id]) }}">{{ $sub->name }}</a>
                @endforeach
            </p>
        </div>
    @endforeach
</div>

@endsection
