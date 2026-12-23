@php
    use App\Models\Bookings;

    $s = $booking->status;
    $day = fn ($date) => $date?->translatedFormat('d F Y');
    $return = $booking->returns->first();
    [$icon, $tone, $heading, $text] = match ($s) {
        Bookings::AWAITING_PAYMENT => ['mdi-clock-outline', 'wait', __('Ödemenizi bekliyoruz'), __('Ödemeniz ulaşınca siparişinizi hazırlamaya başlayacağız.')],
        Bookings::RECEIVED => ['mdi-clipboard-check-outline', '', __('Siparişinizi aldık'), __('Ürünleriniz :time içinde kargoya verilecek.', ['time' => setting('cargo_time')])],
        Bookings::PREPARING => ['mdi-package-variant', '', __('Siparişiniz hazırlanıyor'), __('Ürünlerinizi paketliyoruz, kargoya verince haber vereceğiz.')],
        Bookings::SHIPPED => match ($booking->cargo?->state) {
            'delivery' => ['mdi-truck-outline', '', __('Siparişiniz dağıtımda'), __('Kurye adresinize doğru yola çıktı.')],
            'delivered' => ['mdi-home-variant-outline', 'good', __('Kargonuz teslim edildi'), __('Kargo firması gönderinin teslim edildiğini bildirdi.')],
            'failed' => ['mdi-alert-outline', 'wait', __('Kargo teslim edilemedi'), __('Kargo firması teslimatı tamamlayamadı. Ayrıntı aşağıdaki hareketlerde.')],
            'returned', 'cancelled' => ['mdi-alert-outline', 'wait', __('Kargonuz bize dönüyor'), __('Gönderi adresinize ulaştırılamadı, sizinle iletişime geçeceğiz.')],
            default => ['mdi-truck-outline', '', __('Siparişiniz yolda'), $day($booking->cargo_date).' '.__('tarihinde kargoya verildi.')],
        },
        Bookings::DELIVERED => ['mdi-home-variant-outline', 'good', __('Siparişiniz teslim edildi'), $day($booking->delivered_at).' '.__('tarihinde teslim edildi.')],
        Bookings::RETURN_REQUESTED => ['mdi-keyboard-return', 'wait', __('İade talebiniz işlemde'), $return?->status === 'approved' ? __('Talebiniz onaylandı, ürünü bize göndermenizi bekliyoruz.') : __('Talebinizi inceliyoruz, sonucu e-posta ile bildireceğiz.')],
        Bookings::RETURNED => ['mdi-keyboard-return', 'off', __('Siparişiniz iade edildi'), __('İade ettiğiniz ürünler bize ulaştı.')],
        Bookings::CANCELLED => ['mdi-close', 'bad', __('Siparişiniz iptal edildi'), $day($booking->cancel_date).' '.__('tarihinde iptal edildi.')],
        default => ['mdi-alert-outline', 'bad', $booking->status_text, __('Ödeme tamamlanmadığı için sipariş oluşmadı.')],
    };
    // [ad, simge, tamamlandı mı, tarih]
    $steps = [
        [__('Alındı'), 'mdi-clipboard-check-outline', $s !== Bookings::AWAITING_PAYMENT, $booking->created_at],
        [__('Hazırlanıyor'), 'mdi-package-variant', in_array($s, [2, 3, 4, 6, 7]), null],
        [__('Kargoda'), 'mdi-truck-outline', in_array($s, [3, 4, 6, 7]), $booking->cargo_date],
        [__('Teslim edildi'), 'mdi-home-variant-outline', (bool) $booking->delivered_at, $booking->delivered_at],
    ];
    $current = collect($steps)->filter(fn ($step) => $step[2])->keys()->last();
@endphp
<section class="order-status {{ $tone }}">
    <div class="order-status-head">
        <i class="mdi {{ $icon }}" aria-hidden="true"></i>
        <div>
            <h2>{{ $heading }}</h2>
            <p>{{ $text }}</p>
        </div>
        <div class="order-actions">
            @if ($booking->cargo?->tracking_link && in_array($s, [3, 4]))
                <a class="btn primary-button" href="{{ $booking->cargo->tracking_link }}" target="_blank" rel="noopener">{{ __('Kargoyu Takip Et') }}</a>
            @endif
            @include('user.orders.partials.actions')
        </div>
    </div>

    @if (! in_array($s, [Bookings::CANCELLED, Bookings::INCOMPLETE]))
        <ol class="order-timeline">
            @foreach ($steps as $i => [$name, $step_icon, $done, $date])
                <li class="{{ $done ? 'done' : '' }}" @if ($i === $current) aria-current="step" @endif>
                    <i class="mdi {{ $step_icon }}" aria-hidden="true"></i>
                    <b>{{ $name }}</b>
                    <small>{{ $done && $date ? $date->translatedFormat('d F, H:i') : '' }}</small>
                </li>
            @endforeach
        </ol>
    @endif

    @if (in_array($s, [Bookings::SHIPPED, Bookings::DELIVERED]) && $booking->cargo?->status_text)
        <div class="order-cargo">
            <i class="mdi mdi-truck-outline" aria-hidden="true"></i>
            <div>
                <small>{{ __('Kargo Durumu') }}</small>
                <b>{{ __($booking->cargo->status_text) }}</b>
                <span>{{ $booking->cargo->status_detail }}@if ($booking->cargo->tracking_no) · {{ __('takip no') }}: {{ $booking->cargo->tracking_no }}@endif</span>
            </div>
            @if ($booking->cargo->movements)
                <span class="tag {{ $booking->cargo->tone }}">{{ __(config("cargo.states.{$booking->cargo->state}")) }}</span>
                <a href="#kargo-hareketleri">{{ __('Bütün hareketler') }}</a>
            @endif
        </div>
    @elseif ($booking->cargo?->tracking_no)
        <p class="order-cargo"><i class="mdi mdi-truck-outline" aria-hidden="true"></i> <span>{{ $booking->cargo->carrier?->name }} {{ __('takip no') }}: <b>{{ $booking->cargo->tracking_no }}</b></span></p>
    @endif

    <dl class="order-meta">
        <div><dt>{{ __('Sipariş No') }}</dt><dd>{{ $booking->order_no }}</dd></div>
        <div><dt>{{ __('Sipariş Tarihi') }}</dt><dd>{{ $booking->created_at->translatedFormat('d F Y H:i') }}</dd></div>
        <div><dt>{{ __('Ürün') }}</dt><dd>{{ $booking->booking_items->sum('quantity') }} {{ __('adet') }}</dd></div>
        <div><dt>{{ __('Tutar') }}</dt><dd>{{ money($booking->grand_total) }} ₺</dd></div>
    </dl>
</section>
