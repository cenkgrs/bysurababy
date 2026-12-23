@extends('index')

@section('content')
    <div class="split">
        <div class="split-side">
            <h2>{{ __('Siparişiniz nerede?') }}</h2>
            <ul class="track-steps">
                @foreach (['mdi-clipboard-check-outline' => __('Siparişiniz alınır'), 'mdi-package-variant-closed' => __('Ürünleriniz hazırlanır'), 'mdi-truck-outline' => __('Kargoya verilir'), 'mdi-home-variant-outline' => __('Size ulaşır')] as $icon => $text)
                    <li><i class="mdi {{ $icon }}" aria-hidden="true"></i> {{ $text }}</li>
                @endforeach
            </ul>
        </div>
        <form class="form-panel" method="post" action="{{ route('order.track.find') }}">
            @csrf
            <p>{{ __('Sipariş numaranız ve siparişte kullandığınız e-posta adresiyle siparişinizi görüntüleyin.') }}</p>
            @include('partials.input', ['name' => 'order_no', 'label' => __('Sipariş No'), 'max' => 20, 'autocomplete' => 'off'])
            <div class="mt-3">@include('partials.input', ['name' => 'email', 'type' => 'email', 'label' => __('E-Posta'), 'max' => 150, 'autocomplete' => 'email'])</div>
            <button type="submit" class="btn primary-button mt-3">{{ __('Siparişi Bul') }}</button>
        </form>
    </div>
@endsection
