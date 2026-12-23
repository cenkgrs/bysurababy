@extends('index')

@section('content')

    @include('home.partials.banners')

    @include('home.partials.stickers')

    @include('home.partials.category_stickers')

    @include('home.partials.marquee')

    @include('home.partials.last_products')

    @include('home.partials.banner_grid', ['banners' => $double_banners, 'class' => 'banner-double'])

    @include('home.partials.popular')

    @include('home.partials.banner_grid', ['banners' => $triple_banners, 'class' => 'banner-triple'])

    @include('home.partials.blogs')

    @include('home.partials.banner_grid', ['banners' => $middle_banners, 'class' => 'banner-wide'])

@endsection
