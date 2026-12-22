@extends('user.layout')

@section('account')
    @if ($orders->isEmpty())
        <h4 class="color-primary">{{ __('Herhangi bir siparişiniz bulunmamaktadır') }}</h4>
    @else
        @include('user.orders.partials.list')
        <div class="mt2">{{ $orders->links() }}</div>
    @endif
@endsection
