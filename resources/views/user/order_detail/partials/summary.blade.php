<div class="order">
    <div class="order-header">
        <div class="row order-summary align-items-center">
            <div class="col-lg-2 col-6 mb-2">
                <h6>{{ __('Sipariş No') }}</h6>
                <small>{{ $booking->order_no }}</small>
            </div>
            <div class="col-lg-3 col-6 mb-2">
                <h6>{{ __('Sipariş Tarihi') }}</h6>
                <small>{{ $booking->created_at->translatedFormat('d F Y H:i') }}</small>
            </div>
            <div class="col-lg-3 col-6 mb-2">
                <h6>{{ __('Durum') }}</h6>
                <small>{{ $booking->status_text }}</small>
            </div>
            <div class="col-lg-2 col-6 mb-2">
                <h6>{{ __('Tutar') }}</h6>
                <small>{{ money($booking->grand_total) }} ₺</small>
            </div>
            <div class="col-lg-2 col-12">
                @include('user.orders.partials.actions')
            </div>
        </div>
    </div>
</div>
