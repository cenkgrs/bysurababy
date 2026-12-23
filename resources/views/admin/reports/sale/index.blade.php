@extends('admin.index', ['title' => 'Sipariş '.$booking->order_no, 'back' => ['Siparişler', route('admin.reports.sales')]])
@php($label = [\App\Services\Payments\PaymentManager::class, 'label'])
@php($s = $booking->status)
@php($m = $booking->marketplace)

@section('page-tag')<span class="badge badge-{{ $booking->badge }}">{{ $booking->short_status }}</span>@endsection
@section('page-intro'){{ $booking->created_at->translatedFormat('d F Y H:i') }} · {{ $booking->channel }}{{ $booking->marketplace_order ? ' (no: '.$booking->marketplace_order.')' : '' }} · {{ money($booking->grand_total) }} ₺@endsection

@section('content')
    <x-panel class="order-bar">
        @if (in_array($s, [0, 1, 2, 3, 4]))
            <ol class="steps">
                @foreach (['Alındı', 'Hazırlanıyor', 'Kargoda', 'Teslim edildi'] as $i => $step)
                    <li class="{{ $s > $i + 1 || $s === 4 ? 'done' : ($s === $i + 1 ? 'now' : '') }}">{{ $step }}</li>
                @endforeach
            </ol>
        @endif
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
            @if (! $m && in_array($s, [1, 2, 3]))
                <form class="ship" method="post" action="{{ route('admin.reports.sale.operate', $booking->request_id) }}">
                    @csrf
                    <select name="carrier_id" class="form-control" aria-label="Kargo firması" required>
                        <option value="">Kargo firması seçin</option>
                        @foreach ($carriers as $carrier)
                            <option value="{{ $carrier->id }}" @selected($booking->cargo?->carrier_id == $carrier->id)>{{ $carrier->name }}</option>
                        @endforeach
                        <option value="none" @selected($s === 3 && ! $booking->cargo?->carrier_id)>Firma yok, kendim teslim ediyorum</option>
                    </select>
                    <input name="tracking_no" class="form-control" placeholder="Takip no" aria-label="Takip no" value="{{ $booking->cargo?->tracking_no }}">
                    <button class="btn btn-info" name="operation" value="ship">{{ $s === 3 ? 'Takip Bilgisini Güncelle' : 'Kargoya Ver' }}</button>
                </form>
            @endif
            @if (! $m && $s === 3)
                <form method="post" action="{{ route('admin.reports.sale.operate', $booking->request_id) }}">
                    @csrf
                    <button class="btn btn-success" name="operation" value="deliver">Teslim Edildi</button>
                </form>
            @endif
            @if ($m && in_array($s, [1, 2]))
                @if ($m->connected && $m->driver()->canReject)
                    <form class="ship" method="post" action="{{ route('admin.reports.sale.operate', $booking->request_id) }}" data-confirm="Sipariş iptal edilsin mi? {{ $m->name }} müşteriye parasını iade eder. Satıcı iptali mağaza puanını etkileyebilir.">
                        @csrf
                        <select name="reason" class="form-control" aria-label="İptal nedeni" required>
                            <option value="">İptal nedeni</option>
                            @foreach ($m->driver()->reasons() as $key => $reason)<option value="{{ $key }}">{{ $reason }}</option>@endforeach
                        </select>
                        <button class="btn btn-outline-danger" name="operation" value="cancel">İptal Et</button>
                    </form>
                @endif
                <small class="text-muted">Kargo ve teslim bilgisi pazaryerinden gelir.{{ $m->connected && ! $m->driver()->canReject ? ' İptali '.$m->name.' panelinden yapın.' : '' }}</small>
            @endif
            @if (! $m && $booking->canCancel() && ! ($s === 0 && $booking->payment_method === 'iyzico'))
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
    </x-panel>

    <div class="cols-2-1">
        <div>
            <x-panel title="Ürünler" table>
                <table>
                    <thead><tr><th>Ürün</th><th class="num">Adet</th><th class="num">Birim Fiyat</th><th class="num">Toplam</th><th class="num">Kazanç</th></tr></thead>
                    <tbody>
                        @foreach ($booking->booking_items as $item)
                            <tr>
                                <td data-label="Ürün"><div class="item"><img class="thumb" src="{{ $item->image_url }}" alt=""><div><b>{{ $item->name }}</b><small>{{ collect([$item->product?->code, $item->variant])->filter()->implode(' · ') }}</small></div></div></td>
                                <td data-label="Adet" class="num">{{ $item->quantity }}@if ($item->refunded_quantity) <small class="text-danger">({{ $item->refunded_quantity }} iade)</small>@endif</td>
                                <td data-label="Birim Fiyat" class="num">{{ money($item->unit_price) }} ₺</td>
                                <td data-label="Toplam" class="num">{{ money($item->total_price) }} ₺</td>
                                <td data-label="Kazanç" class="num">{{ money($item->total_earning) }} ₺</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <dl class="totals">
                    <dt>Ürünler</dt><dd>{{ money($booking->total_price) }} ₺</dd>
                    <dt>Kargo</dt><dd>{{ money($booking->cargo_price) }} ₺</dd>
                    @if ($booking->payment_fee > 0)<dt>Hizmet bedeli</dt><dd>{{ money($booking->payment_fee) }} ₺</dd>@endif
                    <dt><b>Toplam</b></dt><dd><b>{{ money($booking->grand_total) }} ₺</b></dd>
                    @if ($m)<dt class="text-muted">Kazançtan {{ $m->name }} komisyonu düşülmemiştir.</dt><dd></dd>@endif
                </dl>
            </x-panel>

            @if ($booking->cargo?->carrier?->connected && $booking->cargo_date)
                @php($cargo = $booking->cargo)
                <x-panel :title="'Kargo Durumu: '.$cargo->carrier->name">
                    <x-slot:actions>
                        @if ($s === 3)
                            <form method="post" action="{{ route('admin.reports.sale.operate', $booking->request_id) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary" name="operation" value="cargo">Şimdi Sorgula</button>
                            </form>
                        @endif
                    </x-slot:actions>
                    @if ($cargo->error)<p class="alert alert-warning">{{ $cargo->error }}</p>@endif
                    <p class="cargo-now">
                <b>{{ $cargo->status_text }}</b>
                @if ($cargo->state)<span class="badge badge-{{ ['good' => 'success', 'wait' => 'warning', 'bad' => 'danger'][$cargo->tone] ?? 'info' }}">{{ config("cargo.states.$cargo->state") }}</span>@endif
                        @if ($cargo->checked_at)<small class="text-muted">Son sorgu: {{ $cargo->checked_at->format('d.m.Y H:i') }}</small>@endif
                    </p>
                    <ul class="timeline">
                        @foreach ($cargo->movements ?? [] as $m)
                            <li><small class="text-muted">{{ $m['at'] ? \Carbon\Carbon::parse($m['at'])->format('d.m.Y H:i') : '' }}{{ $m['place'] ? ' · '.$m['place'] : '' }}</small><br>{{ $m['text'] }}</li>
                        @endforeach
                    </ul>
                </x-panel>
            @endif

            <x-panel title="Geçmiş">
                <ul class="timeline">
                    @foreach ($booking->events as $event)
                        <li><small class="text-muted">{{ $event->created_at->format('d.m.Y H:i') }}{{ $event->actor ? ' · '.$event->actor : '' }}</small><br>{{ $event->text }}</li>
                    @endforeach
                </ul>
            </x-panel>
        </div>
        <div>
            <x-panel title="Müşteri">
                <dl class="details">
                    <dt>Ad</dt><dd>{{ $booking->contact?->name }} {{ $booking->contact?->surname }} <small>({{ $m?->name ?? ($booking->user_id ? 'üye' : 'misafir') }})</small></dd>
                    @if ($booking->contact?->email)<dt>E-posta</dt><dd><a href="mailto:{{ $booking->contact?->email }}">{{ $booking->contact?->email }}</a></dd>@endif
                    <dt>Telefon</dt><dd><a href="tel:{{ $booking->contact?->phone }}">{{ $booking->contact?->phone }}</a></dd>
                    @if ($booking->customer_note)<dt>Not</dt><dd>{{ $booking->customer_note }}</dd>@endif
                </dl>
            </x-panel>
            <x-panel title="Adresler">
                <dl class="details">
                    <dt>Teslimat</dt>
                    <dd>{{ $booking->ship_name }} {{ $booking->ship_surname }}, {{ $booking->ship_phone }}<br>{{ $booking->ship_address }}<br>{{ $booking->ship_zip_no }} {{ $booking->ship_district }} / {{ $booking->ship_city }}</dd>
                    @if ($booking->cargo?->tracking_link)<dt>Kargo</dt><dd>{{ $booking->cargo->carrier_label }} <a href="{{ $booking->cargo->tracking_link }}" target="_blank" rel="noopener">{{ $booking->cargo->tracking_no }}</a></dd>@elseif ($m && $booking->cargo?->carrier_name)<dt>Kargo</dt><dd>{{ $booking->cargo->carrier_name }} {{ $booking->cargo->tracking_no }}</dd>@endif
                    <dt>Fatura</dt>
                    <dd>
                        {{ $booking->billing?->type === 'company' ? $booking->billing->firm_name : $booking->billing?->name.' '.$booking->billing?->surname }}<br>
                        {{ $booking->billing?->address }}<br>{{ $booking->billing?->zip_no }} {{ $booking->billing?->district }} / {{ $booking->billing?->city }}
                        @if ($booking->billing?->type === 'company')<br>{{ $booking->billing->tax_authority }} / {{ $booking->billing->tax_no }}@endif
                    </dd>
                </dl>
            </x-panel>
            @include('admin.invoices.panel')
            <x-panel title="Ödeme">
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
    </div>
@endsection
