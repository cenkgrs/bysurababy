<div class="order mt2">
    <div class="order-header">
        <h6 class="mt-2">{{ __('Teslimat Bilgileri') }}</h6>
    </div>
    <div class="order-body">
        <div class="payment-details">
            <ul>
                <li>{{ __('Alıcı') }} <span>{{ $booking->ship_name }} {{ $booking->ship_surname }}</span></li>
                <li>{{ __('Telefon') }} <span>{{ $booking->ship_phone }}</span></li>
                <li>{{ __('İl / İlçe') }} <span>{{ $booking->ship_city }} / {{ $booking->ship_district }}</span></li>
            </ul>
        </div>

        <small class="d-block">{{ $booking->ship_address }}</small>
    </div>
</div>
