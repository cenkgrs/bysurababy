<div class="orders">
    @foreach ($orders as $order)
        <div class="order mb-3">
            <div class="order-header">
                <div class="row order-summary">
                    <div class="col-lg-3 col-6">
                        <h6>{{ __('Sipariş Tarihi') }}</h6>
                        <small>{{ $order->created_at->translatedFormat('d F Y H:i') }}</small>
                    </div>
                    <div class="col-lg-2 col-6">
                        <h6>{{ __('Sipariş Özeti') }}</h6>
                        <small>{{ $order->booking_items->sum('quantity') }} {{ __('Ürün') }}</small>
                    </div>
                    <div class="col-lg-3 col-6">
                        <h6>{{ __('Alıcı') }}</h6>
                        <small>{{ $order->ship_name }} {{ $order->ship_surname }}</small>
                    </div>
                    <div class="col-lg-2 col-6">
                        <h6>{{ __('Tutar') }}</h6>
                        <small>{{ money($order->grand_total) }} ₺</small>
                    </div>
                    <div class="col-lg-2 col-12">
                        <a class="btn primary-button" href="{{ route('order', $order->request_id) }}"><span>{{ __('Sipariş Detayı') }}</span></a>
                    </div>
                </div>
            </div>
            <div class="order-body">
                <div class="order-product">
                    <div class="row">
                        <div class="col-lg-5 col-12">
                            <h6>{{ $order->status_text }}</h6>
                            <small>@include('user.orders.partials.status_note')</small>
                        </div>
                        <div class="col-lg-4 col-12">
                            @foreach ($order->booking_items as $item)
                                <img src="{{ $item->image_url }}" alt="{{ $item->name }}">
                            @endforeach
                        </div>
                        <div class="col-lg-3 col-12">
                            @include('user.orders.partials.actions', ['booking' => $order])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
