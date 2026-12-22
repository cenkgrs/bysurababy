@extends('admin.index', ['title' => 'Analitik'])

@section('content')
    <x-panel title="Tarih aralığı" icon="mdi-calendar-range">
        <div class="d-flex flex-wrap align-items-end filter-row">
            <div class="btn-group" role="group" aria-label="Hazır aralıklar">
                @foreach ([7 => 'Son 7 gün', 30 => 'Son 30 gün', 90 => 'Son 90 gün'] as $days => $label)
                    <a class="btn {{ $range === $days ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('admin.analytics', ['range' => $days]) }}">{{ $label }}</a>
                @endforeach
            </div>
            <form method="get" class="d-flex flex-wrap align-items-end filter-row">
                <x-field name="from" label="Başlangıç" type="date" :value="$from->toDateString()" />
                <x-field name="to" label="Bitiş" type="date" :value="$to->toDateString()" />
                <button class="btn btn-primary">Uygula</button>
            </form>
        </div>
    </x-panel>

    @include('admin.partials.kpis', ['kpis' => [
        ['Sipariş', $report['orders'], $report['cancelled'] ? $report['cancelled'].' iptal' : null],
        ['Ciro', money($report['total']).' ₺', $report['refunded'] > 0 ? 'İade sonrası '.money($report['net']).' ₺' : null],
        ['Kazanç', money($report['earning']).' ₺', null],
        ['Ortalama sepet', money($report['average']).' ₺', null],
        ['Ziyaretçi', number_format($report['visitors'], 0, ',', '.'), 'Günlük tekil ziyaretçilerin toplamı'],
        ['Dönüşüm', '%'.number_format($report['conversion'], 2, ',', '.'), 'Sipariş / ziyaretçi'],
    ]])

    @include('admin.partials.charts')

    <div class="row">
        <div class="col-lg-6">
            <x-panel title="Satın alma adımları" icon="mdi-filter-variant">
                @include('admin.analytics.bars', ['rows' => $report['funnel']])
            </x-panel>
        </div>
        <div class="col-lg-6">
            <x-panel title="Trafik kaynakları" icon="mdi-link-variant">
                @include('admin.analytics.bars', ['rows' => $report['sources']->pluck('value', 'name')])
                <small class="text-muted">Başka siteden veya utm_source ile gelen ziyaretçiler.</small>
            </x-panel>
        </div>
        <div class="col-lg-6">
            <x-panel title="En çok satan ürünler (adet)" icon="mdi-trophy-outline">
                @include('admin.analytics.bars', ['rows' => $report['top_sold']->pluck('value', 'name')])
            </x-panel>
        </div>
        <div class="col-lg-6">
            <x-panel title="En çok görüntülenen ürünler" icon="mdi-eye-outline">
                @include('admin.analytics.bars', ['rows' => $report['top_viewed']->pluck('value', 'name')])
            </x-panel>
        </div>
        <div class="col-lg-6">
            <x-panel title="Cihaz" icon="mdi-cellphone">
                @include('admin.analytics.bars', ['rows' => $report['devices']->mapWithKeys(fn ($v, $k) => [$k === 'mobile' ? 'Mobil' : 'Masaüstü' => $v])])
            </x-panel>
        </div>
        <div class="col-lg-6">
            <x-panel title="Ödeme yöntemi (sipariş)" icon="mdi-credit-card-outline">
                @include('admin.analytics.bars', ['rows' => $report['methods']->mapWithKeys(fn ($v, $k) => [\App\Services\Payments\PaymentManager::label($k) => $v])])
            </x-panel>
        </div>
    </div>

    <x-panel title="Günlük tablo" icon="mdi-table" table>
        <details>
            <summary class="p-3">Tabloyu göster</summary>
            <table>
                <thead><tr><th>Gün</th><th>Ziyaretçi</th><th>Sipariş</th><th>Ciro</th></tr></thead>
                <tbody>
                    @foreach (array_reverse($report['days']) as $day)
                        <tr>
                            <td data-label="Gün">{{ \Carbon\Carbon::parse($day['day'])->translatedFormat('d F Y') }}</td>
                            <td data-label="Ziyaretçi">{{ $day['visitors'] }}</td>
                            <td data-label="Sipariş">{{ $day['orders'] }}</td>
                            <td data-label="Ciro">{{ money($day['total']) }} ₺</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    </x-panel>
@endsection
