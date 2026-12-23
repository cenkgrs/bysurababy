<div class="orders">
    @foreach ($orders as $order)
        @php($tone = [0 => 'wait', 4 => 'good', 5 => 'bad', 6 => 'wait', 7 => 'off'][$order->status] ?? '')
        <article class="order-row">
            <div class="order-row-images">
                @foreach ($order->booking_items->take(3) as $item)
                    <img src="{{ $item->image_url }}" alt="{{ $item->name }}">
                @endforeach
                @if ($order->booking_items->count() > 3)
                    <span>+{{ $order->booking_items->count() - 3 }}</span>
                @endif
            </div>
            <div class="order-row-text">
                <span class="tag {{ $tone }}">{{ $order->status_text }}</span>
                <p>@include('user.orders.partials.status_note')</p>
                @if (in_array($order->status, [3, 4]) && $order->cargo?->status_text)
                    <p class="order-row-cargo"><i class="mdi mdi-truck-outline" aria-hidden="true"></i> {{ __('Kargo') }}: <b>{{ __($order->cargo->status_text) }}</b></p>
                @endif
                <small>{{ __('Sipariş No') }}: {{ $order->order_no }} · {{ $order->booking_items->sum('quantity') }} {{ __('ürün') }}</small>
            </div>
            <b>{{ money($order->grand_total) }} ₺</b>
            <div class="order-actions">
                <a class="btn primary-button" href="{{ route('order', $order->request_id) }}">{{ __('Sipariş Detayı') }}</a>
                @include('user.orders.partials.actions', ['booking' => $order])
            </div>
        </article>
    @endforeach
</div>
