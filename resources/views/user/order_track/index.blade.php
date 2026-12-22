@extends('index')

@section('content')
    <div class="row mt2">
        <div class="col-lg-6">
            <form class="form-panel" method="post" action="{{ route('order.track.find') }}">
                @csrf
                <p>{{ __('Sipariş numaranız ve siparişte kullandığınız e-posta adresiyle siparişinizi görüntüleyin.') }}</p>
                @include('partials.input', ['name' => 'order_no', 'label' => __('Sipariş No'), 'max' => 20, 'autocomplete' => 'off'])
                <div class="mt-3">@include('partials.input', ['name' => 'email', 'type' => 'email', 'label' => __('E-Posta'), 'max' => 150, 'autocomplete' => 'email'])</div>
                <button type="submit" class="btn primary-button mt-3">{{ __('Siparişi Bul') }}</button>
            </form>
        </div>
    </div>
@endsection
