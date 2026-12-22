@extends('index')

@section('content')

<ul class="categories mt2">
    @foreach ($list as $category)
        <li class="category">
            <a href="{{ route('category', $category->slug) }}">
                <span>{{ $category->name }}</span>
            </a>
        </li>
    @endforeach
</ul>

@endsection
