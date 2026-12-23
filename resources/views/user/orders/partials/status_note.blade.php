@if ($order->status == 3 && $order->cargo_date)
    {{ $order->cargo_date->translatedFormat('d F Y') }} {{ __('tarihinde kargoya verildi.') }}
@elseif ($order->status == 4 && $order->delivered_at)
    {{ $order->delivered_at->translatedFormat('d F Y') }} {{ __('tarihinde teslim edildi.') }}
@elseif ($order->status == 5 && $order->cancel_date)
    {{ $order->cancel_date->translatedFormat('d F Y') }} {{ __('tarihinde iptal edildi.') }}
@else
    {{ $order->created_at->translatedFormat('d F Y') }} {{ __('tarihinde sipariş verildi.') }}
@endif
