@if ($booking->payment_method === 'bank' && $booking->status === \App\Models\Bookings::AWAITING_PAYMENT)
    <div class="form-panel mb-3">
        <h5>{{ __('Ödeme Bilgileri') }}</h5>
        <p>{{ __('Aşağıdaki hesaba') }} <b class="color-primary">{{ money($booking->grand_total) }} ₺</b> {{ __('gönderin ve açıklamaya') }} <b class="color-primary">{{ $booking->order_no }}</b> {{ __('yazın.') }}</p>
        @foreach (\App\Services\Payments\BankTransferGateway::accounts() as $account)
            <p class="mb-1"><i class="mdi mdi-bank-outline color-primary mr1"></i>{{ $account }}</p>
        @endforeach
    </div>
@endif
