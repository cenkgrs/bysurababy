@php
    $s = $booking->status;
    $steps = [
        [__('Siparişiniz Alındı'), $s != 0],
        [__('Siparişiniz Hazırlanıyor'), in_array($s, [2, 3, 4, 6, 7])],
        [__('Kargoya Verildi'), in_array($s, [3, 4, 6, 7])],
        [__('Teslim Edildi'), (bool) $booking->delivered_at],
    ];
@endphp
@if (! in_array($s, [5, 8]))
<div class="order mt2">
    <div class="order-header">
        <h6 class="mt-2">{{ __('Kargo Bilgileri') }}</h6>
    </div>
    <div class="order-body">
        <div class="row">
            @foreach ($steps as [$text, $done])
                <div class="col-lg-3 col-3">
                    <div class="category-sticker m-auto mt-3" style="width: 4rem">
                        <i class="mdi text-center {{ $done ? 'color-primary mdi-thumb-up-outline' : 'mdi-dots-horizontal' }}" style="display:block"></i>
                    </div>
                    <p class="cargo-status-text text-center mt-3 {{ $done ? 'color-primary' : '' }}">{{ $text }}</p>
                </div>
            @endforeach
        </div>
        @if ($booking->cargo?->tracking_no)
            <p class="text-center mb-0">
                {{ $booking->cargo->carrier?->name }} {{ __('takip no') }}: <b>{{ $booking->cargo->tracking_no }}</b>
                @if ($booking->cargo->tracking_link)
                    · <a class="color-primary" href="{{ $booking->cargo->tracking_link }}" target="_blank" rel="noopener">{{ __('Kargoyu takip et') }}</a>
                @endif
            </p>
        @endif
    </div>
</div>
@endif
