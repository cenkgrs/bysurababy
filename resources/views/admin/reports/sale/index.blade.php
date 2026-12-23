@extends('admin.index', ['title' => 'Sipariş '.$booking->order_no])
@php($label = [\App\Services\Payments\PaymentManager::class, 'label'])

@section('content')
    <x-panel :title="'Sipariş '.$booking->order_no" icon="mdi-cart-outline">
        <x-slot:actions><span class="badge badge-{{ $booking->badge }}">{{ $booking->status_text }}</span></x-slot:actions>

        @php($s = $booking->status)
        <div class="operations">
            @if ($s === 0 && $booking->payment_method === 'bank')
                <form method="post" action="{{ route('admin.reports.sale.operate', $booking->request_id) }}" data-confirm="{{ money($booking->grand_total) }} ₺ hesabınıza ulaştı mı?">
                    @csrf
                    <button class="btn btn-success" name="operation" value="paid">Ödeme Alındı</button>
                </form>
            @endif
            @if ($s === 1)
                <form method="post" action="{{ route('admin.reports.sale.operate', $booking->request_id) }}">
                    @csrf
                    <button class="btn btn-primary" name="operation" value="prepare">Hazırlanıyor</button>
                </form>
            @endif
            @if (in_array($s, [1, 2, 3]))
                <form class="ship" method="post" action="{{ route('admin.reports.sale.operate', $booking->request_id) }}">
                    @csrf
                    <select name="carrier_id" class="form-control" aria-label="Kargo firması">
                        <option value="">Kargo firması</option>
                        @foreach ($carriers as $carrier)
                            <option value="{{ $carrier->id }}" @selected($booking->cargo?->carrier_id == $carrier->id)>{{ $carrier->name }}</option>
                        @endforeach
                    </select>
                    <input name="tracking_no" class="form-control" placeholder="Takip no" aria-label="Takip no" value="{{ $booking->cargo?->tracking_no }}">
                    <button class="btn btn-info" name="operation" value="ship">{{ $s === 3 ? 'Takip Bilgisini Güncelle' : 'Kargoya Ver' }}</button>
                </form>
            @endif
            @if ($s === 3)
                <form method="post" action="{{ route('admin.reports.sale.operate', $booking->request_id) }}">
                    @csrf
                    <button class="btn btn-success" name="operation" value="deliver">Teslim Edildi</button>
                </form>
            @endif
            @if ($booking->canCancel() && ! ($s === 0 && $booking->payment_method === 'iyzico'))
                <form method="post" action="{{ route('admin.reports.sale.operate', $booking->request_id) }}"
                    data-confirm="Sipariş iptal edilsin mi?{{ $booking->payment_status === 'paid' ? ($booking->payment_method === 'iyzico' ? ' Ödeme karta iade edilir.' : ' Ödemeyi elle iade etmeniz gerekir.') : '' }}">
                    @csrf
                    <button class="btn btn-outline-danger" name="operation" value="cancel">İptal Et</button>
                </form>
            @endif
            @if ($s === 6)
                <a class="btn btn-warning" href="{{ route('admin.returns') }}">İade Talebini İncele</a>
            @endif
        </div>

        <div class="row mt-3">
            <dl class="col-lg-4 details">
                <dt>Tarih</dt><dd>{{ $booking->created_at->translatedFormat('d F Y H:i') }}</dd>
                <dt>Müşteri</dt><dd>{{ $booking->contact?->name }} {{ $booking->contact?->surname }} {{ $booking->user_id ? '(üye)' : '(misafir)' }}</dd>
                <dt>E-posta</dt><dd><a href="mailto:{{ $booking->contact?->email }}">{{ $booking->contact?->email }}</a></dd>
                <dt>Telefon</dt><dd><a href="tel:{{ $booking->contact?->phone }}">{{ $booking->contact?->phone }}</a></dd>
                @if ($booking->customer_note)<dt>Müşteri notu</dt><dd>{{ $booking->customer_note }}</dd>@endif
            </dl>
            <dl class="col-lg-4 details">
                <dt>Teslimat</dt>
                <dd>{{ $booking->ship_name }} {{ $booking->ship_surname }}, {{ $booking->ship_phone }}<br>{{ $booking->ship_address }}<br>{{ $booking->ship_zip_no }} {{ $booking->ship_district }} / {{ $booking->ship_city }}</dd>
                @if ($booking->cargo?->tracking_link)<dt>Kargo</dt><dd><a href="{{ $booking->cargo->tracking_link }}" target="_blank" rel="noopener">{{ $booking->cargo->tracking_no }}</a></dd>@endif
            </dl>
            <dl class="col-lg-4 details">
                <dt>Fatura</dt>
                <dd>
                    {{ $booking->billing?->type === 'company' ? $booking->billing->firm_name : $booking->billing?->name.' '.$booking->billing?->surname }}<br>
                    {{ $booking->billing?->address }}<br>{{ $booking->billing?->zip_no }} {{ $booking->billing?->district }} / {{ $booking->billing?->city }}
                    @if ($booking->billing?->type === 'company')<br>{{ $booking->billing->tax_authority }} / {{ $booking->billing->tax_no }}@endif
                </dd>
            </dl>
        </div>
    </x-panel>

    <x-panel title="Ürünler" icon="mdi-package-variant-closed" table>
        <table>
            <thead><tr><th></th><th>Kod</th><th>Ürün İsmi</th><th>Adet</th><th>Birim Fiyat</th><th>Toplam</th><th>Kazanç</th></tr></thead>
            <tbody>
                @foreach ($booking->booking_items as $item)
                    <tr>
                        <td><img class="thumb" src="{{ $item->image_url }}" alt=""></td>
                        <td data-label="Kod">{{ $item->product?->code }}</td>
                        <td data-label="Ürün İsmi">{{ $item->name }} @if ($item->variant)<small class="text-muted">{{ $item->variant }}</small>@endif</td>
                        <td data-label="Adet">{{ $item->quantity }}@if ($item->refunded_quantity) <small class="text-danger">({{ $item->refunded_quantity }} iade)</small>@endif</td>
                        <td data-label="Birim Fiyat">{{ money($item->unit_price) }} ₺</td>
                        <td data-label="Toplam">{{ money($item->total_price) }} ₺</td>
                        <td data-label="Kazanç">{{ money($item->total_earning) }} ₺</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <dl class="totals">
            <dt>Ürünler</dt><dd>{{ money($booking->total_price) }} ₺</dd>
            <dt>Kargo</dt><dd>{{ money($booking->cargo_price) }} ₺</dd>
            @if ($booking->payment_fee > 0)<dt>Hizmet bedeli</dt><dd>{{ money($booking->payment_fee) }} ₺</dd>@endif
            <dt><b>Toplam</b></dt><dd><b>{{ money($booking->grand_total) }} ₺</b></dd>
        </dl>
    </x-panel>

    @if ($booking->cargo?->carrier?->connected && $booking->cargo_date)
        @php($cargo = $booking->cargo)
        <x-panel :title="'Kargo Hareketleri: '.$cargo->carrier->name" icon="mdi-truck-outline">
            <x-slot:actions>
                @if ($s === 3)
                    <form method="post" action="{{ route('admin.reports.sale.operate', $booking->request_id) }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-primary" name="operation" value="cargo">Şimdi Sorgula</button>
                    </form>
                @endif
            </x-slot:actions>
            @if ($cargo->error)<p class="alert alert-warning">{{ $cargo->error }}</p>@endif
            <p>
                <b>{{ $cargo->state ? config("cargo.states.$cargo->state") : 'Firmadan henüz hareket gelmedi' }}</b>
                @if ($cargo->checked_at)<small class="text-muted">Son sorgu: {{ $cargo->checked_at->format('d.m.Y H:i') }}</small>@endif
            </p>
            <ul class="timeline">
                @foreach ($cargo->movements ?? [] as $m)
                    <li><small class="text-muted">{{ $m['at'] ? \Carbon\Carbon::parse($m['at'])->format('d.m.Y H:i') : '' }}{{ $m['place'] ? ' · '.$m['place'] : '' }}</small><br>{{ $m['text'] }}</li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    <div class="row">
        <div class="col-lg-6">
            <x-panel title="Ödeme" icon="mdi-credit-card-outline">
                @foreach ($booking->payments as $payment)
                    <p>
                        <b>{{ $label($payment->method) }}</b>: {{ ['paid' => 'Ödendi', 'pending' => 'Bekliyor', 'failed' => 'Başarısız'][$payment->status] ?? $payment->status }},
                        {{ money($payment->paid_amount ?? $payment->amount) }} ₺
                        @if ($payment->is_demo) <span class="badge bg-warning text-dark">Deneme, para çekilmedi</span> @endif
                        @if ($payment->installment > 1) ({{ $payment->installment }} taksit) @endif
                        @if ($payment->card)<br><small class="text-muted">{{ $payment->card }}</small>@endif
                        @if ($payment->payment_id)<br><small class="text-muted">iyzico ödeme no: {{ $payment->payment_id }}</small>@endif
                        @if ($payment->error)<br><small class="text-danger">{{ $payment->error }}</small>@endif
                    </p>
                @endforeach
                @foreach ($booking->refunds as $refund)
                    @include('admin.returns.refund')
                @endforeach
            </x-panel>
        </div>
        <div class="col-lg-6">
            <x-panel title="Geçmiş" icon="mdi-history">
                <ul class="timeline">
                    @foreach ($booking->events as $event)
                        <li><small class="text-muted">{{ $event->created_at->format('d.m.Y H:i') }}{{ $event->actor ? ' · '.$event->actor : '' }}</small><br>{{ $event->text }}</li>
                    @endforeach
                </ul>
            </x-panel>
        </div>
    </div>
@endsection
