@extends('admin.index', ['title' => 'Faturalar'])

@section('page-actions')
    <a class="btn btn-light" href="{{ route('admin.settings', 'fatura') }}"><i class="mdi mdi-cog-outline" aria-hidden="true"></i> Fatura ayarları</a>
@endsection

@section('content')
    @unless ($ready)
        <div class="alert alert-info">Entegratör bağlı değil. <a href="{{ route('admin.settings', 'fatura') }}">Bilgileri girince</a> faturalar buradan kesilir. O zamana kadar kestiğiniz faturayı sipariş sayfasından PDF olarak yükleyebilirsiniz.</div>
    @endunless
    <x-panel table>
        <nav class="tabs" aria-label="Fatura durumu">
            @foreach (['kesilecek' => 'Kesilecek', 'kesilen' => 'Kesilen', 'sorunlu' => 'Sorunlu', 'iptal' => 'İptal'] as $key => $label)
                <a href="{{ route('admin.invoices', ['tab' => $key]) }}" class="{{ $tab === $key ? 'active' : '' }}">{{ $label }}{{ ! empty($counts[$key]) ? " ($counts[$key])" : '' }}</a>
            @endforeach
        </nav>
        <form method="get" class="filters">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="search" class="form-control wide" name="q" value="{{ request('q') }}" placeholder="Sipariş no, müşteri{{ $tab === 'kesilecek' ? '' : ', fatura no' }}" aria-label="Ara">
            <button class="btn btn-light">Ara</button>
        </form>

        @if ($tab === 'kesilecek')
            <form method="post" action="{{ route('admin.invoices.bulk') }}">
                @csrf
                @if ($rows->isNotEmpty())
                    <div class="bulk">
                        <label class="check"><input type="checkbox" data-check-all> Sayfadakilerin hepsi</label>
                        @if ($ready)<button class="btn btn-primary btn-sm" name="operation" value="issue" data-confirm="Seçilen siparişlerin faturası kesilsin mi?">Fatura Kes</button>@endif
                        <button class="btn btn-light btn-sm" name="operation" value="external" data-confirm="Seçilen siparişlerin faturası başka yerde kesildi mi? Listeden çıkarılır.">Dışarıda kesildi, listeden çıkar</button>
                        <small class="text-muted">Yasal süre teslimden sonra 7 gündür. Kargoya verilmemiş siparişin faturasını, taşıyacak firmayı seçmek için sipariş sayfasından kesin.</small>
                    </div>
                @endif
                <table>
                    <thead><tr><th>Sipariş</th><th>Alıcı</th><th>Kanal</th><th class="num">Toplam</th><th>Durum</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($rows as $sale)
                            <tr>
                                <td data-label="Sipariş"><div class="item"><input type="checkbox" name="orders[]" value="{{ $sale->id }}" aria-label="{{ $sale->order_no }}"><div><b>{{ $sale->order_no }}</b><small>{{ $sale->created_at->format('d.m.Y H:i') }}{{ $sale->marketplace_order ? ' · '.$sale->marketplace_order : '' }}</small></div></div></td>
                                <td data-label="Alıcı">{{ $sale->billing?->type === 'company' ? $sale->billing->firm_name : $sale->billing?->name.' '.$sale->billing?->surname }}<small>{{ $sale->billing?->type === 'company' ? 'Şirket' : 'Bireysel' }}</small></td>
                                <td data-label="Kanal">{{ $sale->channel }}</td>
                                <td data-label="Toplam" class="num"><b>{{ money($sale->grand_total) }} ₺</b></td>
                                <td data-label="Durum">
                                    <span class="badge badge-{{ $sale->badge }}">{{ $sale->short_status }}</span>
                                    @if ($sale->cargo?->cargo_date?->lt(now()->subDays(5)))<small class="text-danger">Kargoya verileli {{ (int) $sale->cargo->cargo_date->diffInDays(now()) }} gün oldu</small>@endif
                                </td>
                                <td class="row-actions"><a href="{{ route('admin.reports.sale', $sale->request_id) }}">Sipariş</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">Faturası kesilmemiş sipariş yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </form>
        @else
            <table>
                <thead><tr><th>Fatura</th><th>Sipariş</th><th>Alıcı</th><th class="num">KDV</th><th class="num">Toplam</th><th>Durum</th><th></th></tr></thead>
                <tbody>
                    @forelse ($rows as $invoice)
                        <tr>
                            <td data-label="Fatura"><div><b>{{ $invoice->number ?: '-' }}</b><small>{{ $invoice->kind_text }}{{ $invoice->is_demo ? ', deneme' : '' }}{{ $invoice->issued_at ? ' · '.$invoice->issued_at->format('d.m.Y') : '' }}</small></div></td>
                            <td data-label="Sipariş"><a href="{{ route('admin.reports.sale', $invoice->request_id) }}">{{ $invoice->booking->order_no }}</a><small>{{ $invoice->booking->channel }}</small></td>
                            <td data-label="Alıcı">{{ $invoice->data['buyer']['name'] ?? trim($invoice->booking->contact?->name.' '.$invoice->booking->contact?->surname) }}</td>
                            <td data-label="KDV" class="num">{{ $invoice->vat > 0 ? money($invoice->vat).' ₺' : '-' }}</td>
                            <td data-label="Toplam" class="num"><b>{{ money($invoice->total ?: $invoice->booking->grand_total) }} ₺</b></td>
                            <td data-label="Durum">
                                <div><span class="badge badge-{{ \App\Models\Invoices::STATES[$invoice->state][1] }}">{{ \App\Models\Invoices::STATES[$invoice->state][0] }}</span>
                                @if ($invoice->market_at)<small>{{ $invoice->booking->marketplace?->name }}'a iletildi</small>@endif
                                @if ($invoice->problem)<small class="text-danger invoice-problem">{{ $invoice->problem }}</small>@endif</div>
                            </td>
                            <td class="row-actions">
                                @if ($invoice->viewable)<a href="{{ route('admin.invoices.document', $invoice->id) }}" target="_blank" rel="noopener">Aç</a>@endif
                                <a href="{{ route('admin.reports.sale', $invoice->request_id) }}">Sipariş</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">{{ $tab === 'sorunlu' ? 'Sorunlu fatura yok.' : 'Kayıt yok.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
        {{ $rows->links() }}
    </x-panel>
@endsection
