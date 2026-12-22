@extends('user.layout')

@section('account')
<div class="panel-custom">
    <div class="panel-custom-header">
        <h6>{{ __('Favorilerim') }}</h6>
    </div>
    <div class="panel-custom-body">
        @if ($favorites->isEmpty())
            <h4 class="color-primary text-center">{{ __("Herhangi bir favori ürününüz bulunmamaktadır") }}</h4>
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
