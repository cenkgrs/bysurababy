@extends('user.layout')

@section('account')
    @if ($orders->isEmpty())
        <div class="empty-state">
            <i class="mdi mdi-package-variant" aria-hidden="true"></i>
            <p>{{ __('Herhangi bir siparişiniz bulunmamaktadır') }}</p>
            <a class="btn primary-button" href="{{ route('products') }}">{{ __('Alışverişe Başla') }}</a>
        </div>
    @else
        @include('user.orders.partials.list')
        <div class="mt2">{{ $orders->links() }}</div>
    @endif
@endsection
