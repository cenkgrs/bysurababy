@extends('index')

@section('content')
    <div class="row mt2" id="cart-section">
        @if ($lines->isEmpty())
            <div class="col-lg-12 col-12">
                <h4 class="color-primary">{{ __('Sepetinizde herhangi bir ürün bulunmamaktadır') }}</h4>
                <a class="btn primary-button mt-3" href="{{ route('products') }}">{{ __('Alışverişe Başla') }}</a>
            </div>
        @else
            <div class="col-lg-9">
                @if ($changed)
                    <div class="alert alert-warning">{{ __('Stok durumu değiştiği için sepetiniz güncellendi.') }}</div>
                @endif

                @include('booking.cart.partials.products')

                @include('booking.cart.partials.relatives')
            </div>
            <div class="col-lg-3">
                @include('booking.cart.partials.payment')
            </div>
        @endif
    </div>
@endsection
