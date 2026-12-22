@extends('index')

@section('content')

    @include('home.partials.banners')

    @include('home.partials.category_stickers')

    @include('home.partials.last_products')

    @include('home.partials.popular')

    @include('home.partials.stickers')

    @foreach ($middle_banners as $banner)
        <div class="row mt2">
            <div class="col-lg-12">
                @if ($banner->link)<a href="{{ $banner->link }}">@endif
                    <img style="height: auto; width: 100%" src="{{ $banner->image_url }}" alt="{{ $banner->title }}">
                @if ($banner->link)</a>@endif
            </div>
        </div>
    @endforeach

    @include('home.partials.blogs')

@endsection
