@extends('user.layout')

@section('account')
<div class="panel-custom">
    <div class="panel-custom-header">
        <h6>{{ __('Favorilerim') }}</h6>
    </div>
    <div class="panel-custom-body">
        @if ($favorites->isEmpty())
            <div class="empty-state">
                <i class="mdi mdi-heart-outline" aria-hidden="true"></i>
                <p>{{ __("Herhangi bir favori ürününüz bulunmamaktadır") }}</p>
                <a class="btn primary-button" href="{{ route('products') }}">{{ __('Alışverişe Başla') }}</a>
            </div>
        @else
            <div class="row products">
                @foreach ($favorites as $favorite)
                    <div class="col-lg-4 col-12">
                        @include('products.partials.card', ['product' => $favorite->product, 'favorite' => $favorite])
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
