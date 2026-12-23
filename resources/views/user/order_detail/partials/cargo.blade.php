@php($cargo = $booking->cargo)
@if ($cargo?->movements)
    <section class="order-card">
        <h3>
            <i class="mdi mdi-truck-outline" aria-hidden="true"></i> {{ __('Kargo Hareketleri') }}
            <span class="tag {{ ['delivered' => 'good', 'failed' => 'wait', 'returned' => 'wait', 'cancelled' => 'bad'][$cargo->state] ?? '' }}">{{ __(config("cargo.states.$cargo->state")) }}</span>
        </h3>
        <p class="cargo-no">{{ $cargo->carrier?->name }} @if ($cargo->tracking_no)· {{ __('takip no') }}: <b>{{ $cargo->tracking_no }}</b>@endif</p>
        <ol class="cargo-moves">
            @foreach ($cargo->movements as $m)
                <li>
                    <b>{{ $m['text'] }}</b>
                    <small>{{ implode(' · ', array_filter([$m['at'] ? \Carbon\Carbon::parse($m['at'])->translatedFormat('d F, H:i') : null, $m['place']])) }}</small>
                </li>
            @endforeach
        </ol>
    </section>
@endif
@if ($booking->status === \App\Models\Bookings::SHIPPED && $cargo?->carrier?->connected)
    <div hidden data-cargo="{{ route('order.cargo', [$booking->request_id, $booking->public_token]) }}"></div>
@endif
