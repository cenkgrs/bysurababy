@if ($booking->payment_method === 'bank' && $booking->status === \App\Models\Bookings::AWAITING_PAYMENT)
    <section class="order-card order-bank">
        <h3><i class="mdi mdi-bank" aria-hidden="true"></i> {{ __('Ödeme Bilgileri') }}</h3>
        <p>{{ __('Aşağıdaki hesaba') }} <b>{{ money($booking->grand_total) }} ₺</b> {{ __('gönderin ve açıklamaya') }} <b>{{ $booking->order_no }}</b> {{ __('yazın.') }}</p>
        @foreach (\App\Services\Payments\BankTransferGateway::accounts() as $account)
            <p><b>{{ $account }}</b></p>
        @endforeach
    </section>
@endif
