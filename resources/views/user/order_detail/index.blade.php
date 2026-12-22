@extends('user.layout')

@section('account')
    @include('booking.finalize.bank')

    <div class="orders">

        @include('user.order_detail.partials.summary')

        <div class="row">
            <div class="col-lg-6">
                @include('user.order_detail.partials.delivery')
            </div>
            <div class="col-lg-6">
                @include('user.order_detail.partials.payment')
            </div>
        </div>

        @include('user.order_detail.partials.cargo')

        @include('user.order_detail.partials.returns')

        @include('user.order_detail.partials.products')

    </div>
@endsection
