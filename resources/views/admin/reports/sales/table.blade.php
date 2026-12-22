<table>
    <thead>
        <tr><th>Sipariş No</th><th>Tarih</th><th>Müşteri</th><th>Ürün Adedi</th><th>Ödeme</th><th>Toplam</th><th>Kazanç</th><th>Durum</th><th></th></tr>
    </thead>
    <tbody>
        @forelse ($sales as $sale)
            <tr>
                <td data-label="Sipariş No"><b>{{ $sale->order_no }}</b></td>
                <td data-label="Tarih">{{ $sale->created_at->format('d.m.Y H:i') }}</td>
                <td data-label="Müşteri">{{ $sale->contact?->name }} {{ $sale->contact?->surname }}</td>
                <td data-label="Ürün Adedi">{{ $sale->booking_items->sum('quantity') }}</td>
                <td data-label="Ödeme">{{ \App\Services\Payments\PaymentManager::label($sale->payment_method) }}</td>
                <td data-label="Toplam">{{ money($sale->grand_total) }} ₺</td>
                <td data-label="Kazanç">{{ money($sale->total_earning) }} ₺</td>
                <td data-label="Durum"><span class="badge badge-{{ $sale->badge }}">{{ $sale->status_text }}</span></td>
                <td><a style="font-weight: 500" href="{{ route('admin.reports.sale', $sale->request_id) }}">Detay</a></td>
            </tr>
        @empty
            <tr><td colspan="9">Sipariş yok.</td></tr>
        @endforelse
    </tbody>
</table>
