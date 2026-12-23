@extends('admin.index', ['title' => 'Analitik'])

@section('page-actions')
    <div class="segments" role="group" aria-label="Hazır aralıklar">
        @foreach ([7 => '7 gün', 30 => '30 gün', 90 => '90 gün'] as $days => $label)
            <a class="{{ $range === $days ? 'active' : '' }}" href="{{ route('admin.analytics', ['range' => $days]) }}">{{ $label }}</a>
        @endforeach
    </div>
    <form method="get" class="inline-form">
        <input type="date" class="form-control" name="from" aria-label="Başlangıç" value="{{ $from->toDateString() }}">
        <input type="date" class="form-control" name="to" aria-label="Bitiş" value="{{ $to->toDateString() }}">
        <button class="btn btn-light">Uygula</button>
    </form>
@endsection

@section('content')
    @include('admin.partials.kpis', ['kpis' => [
        ['Sipariş', $report['orders'], $report['cancelled'] ? $report['cancelled'].' iptal' : null],
        ['Ciro', money($report['total']).' ₺', $report['refunded'] > 0 ? 'İade sonrası '.money($report['net']).' ₺' : null],
        ['Kazanç', money($report['earning']).' ₺', null],
        ['Ortalama sepet', money($report['average']).' ₺', null],
        ['Ziyaretçi', number_format($report['visitors'], 0, ',', '.'), 'Günlük tekil ziyaretçilerin toplamı'],
        ['Dönüşüm', '%'.number_format($report['conversion'], 2, ',', '.'), 'Sipariş / ziyaretçi'],
    ]])

    <div class="row">
        <div class="col-lg-6">@include('admin.partials.chart', ['key' => 'total', 'label' => 'Günlük ciro (₺)', 'type' => 'bar'])</div>
        <div class="col-lg-6">@include('admin.partials.chart', ['key' => 'visitors', 'label' => 'Günlük ziyaretçi', 'type' => 'line'])</div>
    </div>

    <div class="row">
        <div class="col-lg-4 col-md-6">
            <x-panel title="Satın alma adımları">
                @include('admin.analytics.bars', ['rows' => $report['funnel']])
            </x-panel>
        </div>
        <div class="col-lg-4 col-md-6">
            <x-panel title="Trafik kaynakları">
                @include('admin.analytics.bars', ['rows' => $report['sources']->pluck('value', 'name')])
                <small class="text-muted">Başka siteden veya utm_source ile gelen ziyaretçiler.</small>
            </x-panel>
        </div>
        <div class="col-lg-4 col-md-6">
            <x-panel title="En çok satan ürünler (adet)">
                @include('admin.analytics.bars', ['rows' => $report['top_sold']->pluck('value', 'name')])
            </x-panel>
        </div>
        <div class="col-lg-4 col-md-6">
            <x-panel title="En çok görüntülenen ürünler">
                @include('admin.analytics.bars', ['rows' => $report['top_viewed']->pluck('value', 'name')])
            </x-panel>
        </div>
        <div class="col-lg-4 col-md-6">
            <x-panel title="Cihaz">
                @include('admin.analytics.bars', ['rows' => $report['devices']->mapWithKeys(fn ($v, $k) => [$k === 'mobile' ? 'Mobil' : 'Masaüstü' => $v])])
            </x-panel>
        </div>
        <div class="col-lg-4 col-md-6">
            <x-panel title="Ödeme yöntemi (sipariş)">
                @include('admin.analytics.bars', ['rows' => $report['methods']->mapWithKeys(fn ($v, $k) => [\App\Services\Payments\PaymentManager::label($k) => $v])])
            </x-panel>
        </div>
    </div>

    <x-panel title="Günlük tablo" table>
        <details>
            <summary>Tabloyu göster</summary>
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
