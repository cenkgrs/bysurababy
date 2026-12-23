@php($compact = $compact ?? false)
<table>
    <thead>
        <tr><th>Sipariş</th><th>Müşteri</th>@unless ($compact)<th>Ödeme</th><th class="num">Adet</th>@endunless<th class="num">Toplam</th>@unless ($compact)<th class="num">Kazanç</th>@endunless<th>Durum</th><th>Kargo Durumu</th><th></th></tr>
    </thead>
    <tbody>
        @forelse ($sales as $sale)
            <tr>
                <td data-label="Sipariş"><b>{{ $sale->order_no }}</b><small>{{ $sale->created_at->format('d.m.Y H:i') }}{{ $sale->marketplace_order ? ' · '.$sale->marketplace_order : '' }}</small></td>
                <td data-label="Müşteri">{{ $sale->contact?->name }} {{ $sale->contact?->surname }}</td>
                @unless ($compact)
                <td data-label="Ödeme">@if ($sale->marketplace_id)<span class="badge badge-info">{{ $sale->channel }}</span>@else{{ $sale->channel }}@endif</td>
                <td data-label="Adet" class="num">{{ $sale->booking_items->sum('quantity') }}</td>
                @endunless
                <td data-label="Toplam" class="num"><b>{{ money($sale->grand_total) }} ₺</b></td>
                @unless ($compact)<td data-label="Kazanç" class="num">{{ money($sale->total_earning) }} ₺</td>@endunless
                <td data-label="Durum"><span class="badge badge-{{ $sale->badge }}">{{ $sale->short_status }}</span></td>
                <td data-label="Kargo Durumu">
                    @if (in_array($sale->status, [3, 4]) && $sale->cargo?->status_text)
                        <div>{{ $sale->cargo->status_text }}<small>{{ $sale->cargo->status_detail }}</small></div>
                    @elseif ($sale->status === 3)
                        <small>{{ $sale->cargo?->carrier_label ?? 'Firma seçilmedi' }}</small>
                    @endif
                </td>
                <td class="row-actions"><a href="{{ route('admin.reports.sale', $sale->request_id) }}">Detay</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="empty">Sipariş yok.</td></tr>
        @endforelse
    </tbody>
</table>
