@extends('index')

@section('content')
    @includeWhen($lines->isNotEmpty(), 'booking.steps', ['step' => 0])
    <div class="row mt2" id="cart-section">
        @if ($lines->isEmpty())
            <div class="empty-state">
                <i class="mdi mdi-cart-outline" aria-hidden="true"></i>
                <p>{{ __('Sepetinizde herhangi bir ürün bulunmamaktadır') }}</p>
                <a class="btn primary-button" href="{{ route('products') }}">{{ __('Alışverişe Başla') }}</a>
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
