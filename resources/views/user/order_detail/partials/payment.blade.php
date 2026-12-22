<div class="order mt2">
    <div class="order-header">
        <h6 class="mt-2">{{ __('Ödeme Bilgileri') }}</h6>
    </div>
    <div class="order-body">
        <div class="payment-details">
            <ul>
                <li>{{ __('Ödeme Yöntemi') }} <span>{{ \App\Services\Payments\PaymentManager::label($booking->payment_method) }}</span></li>
                <li>{{ __('Ürün Toplamı') }} <span>{{ money($booking->total_price) }} ₺</span></li>
                <li>{{ __('Kargo Tutarı') }} <span>{{ $booking->cargo_price > 0 ? money($booking->cargo_price).' ₺' : __('Bedava') }}</span></li>
                @if ($booking->payment_fee > 0)
                    <li>{{ __('Hizmet Bedeli') }} <span>{{ money($booking->payment_fee) }} ₺</span></li>
                @endif
                @if ($booking->refunded_total > 0)
                    <li>{{ __('İade Edilen') }} <span>-{{ money($booking->refunded_total) }} ₺</span></li>
                @endif
            </ul>
        </div>
        <div class="payment-result">
            <span>{{ __('Toplam') }}</span>
            <span>{{ money($booking->grand_total) }} ₺</span>
        </div>
    </div>
</div>
