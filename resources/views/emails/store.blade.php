<!DOCTYPE html>
<html lang="tr">
<body style="margin:0;padding:24px;background:#f5f5f5;font-family:Arial,sans-serif;color:#333">
<div style="max-width:560px;margin:auto;background:#fff;border-radius:8px;padding:32px">
    @if (setting('logo'))
        <img src="{{ upload_url(setting('logo')) }}" alt="{{ setting('store_name') }}" height="36" style="display:block;height:36px;width:auto;max-width:100%;margin-bottom:24px;font-size:20px;font-weight:bold;color:{{ setting('color_primary') }}">
    @else
        <p style="font-size:20px;font-weight:bold;color:{{ setting('color_primary') }};margin-top:0">{{ setting('store_name') }}</p>
    @endif
    <h1 style="font-size:18px">{{ $title }}</h1>

    @foreach ($lines as $line)
        <p style="line-height:1.5">{!! nl2br(e($line)) !!}</p>
    @endforeach

    @if ($booking)
        <table style="width:100%;border-collapse:collapse;font-size:14px;margin:16px 0">
            @foreach ($booking->booking_items as $item)
                <tr>
                    <td style="padding:8px 0;border-bottom:1px solid #eee">{{ $item->name }} @if ($item->variant)({{ $item->variant }})@endif x {{ $item->quantity }}</td>
                    <td style="padding:8px 0;border-bottom:1px solid #eee;text-align:right;white-space:nowrap">{{ money($item->total_price) }} ₺</td>
                </tr>
            @endforeach
            <tr>
                <td style="padding:8px 0">Kargo{{ $booking->payment_fee > 0 ? ' ve hizmet bedeli' : '' }}</td>
                <td style="padding:8px 0;text-align:right">{{ $booking->cargo_price + $booking->payment_fee > 0 ? money($booking->cargo_price + $booking->payment_fee).' ₺' : 'Bedava' }}</td>
            </tr>
            <tr>
                <td style="padding:8px 0;font-weight:bold">Toplam</td>
                <td style="padding:8px 0;text-align:right;font-weight:bold">{{ money($booking->grand_total) }} ₺</td>
            </tr>
        </table>
    @endif

    @if ($buttonUrl)
        <p style="margin:24px 0"><a href="{{ $buttonUrl }}" style="background:{{ setting('color_primary') }};color:{{ \App\Support\Theme::textOn(setting('color_primary')) }};padding:12px 20px;border-radius:4px;text-decoration:none;display:inline-block">{{ $buttonText }}</a></p>
    @endif

    <p style="font-size:12px;color:#888;margin-bottom:0">{{ setting('store_name') }}@if (setting('contact_phone')) · {{ setting('contact_phone') }}@endif</p>
</div>
</body>
</html>
