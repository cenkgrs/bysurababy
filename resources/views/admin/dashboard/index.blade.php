@extends('admin.index', ['title' => 'Özet'])

@section('page-intro', 'Son 30 gün')

@section('content')
    @if ($open = collect($setup)->reject(fn ($s) => $s[1])->count())
        <x-panel class="setup">
            <div>
                <b>Mağazayı yayına hazırlayın</b>
                <small>{{ count($setup) - $open }} / {{ count($setup) }} adım tamam</small>
            </div>
            <ul>
                @foreach ($setup as [$label, $done, $url])
                    <li class="{{ $done ? 'done' : '' }}">
                        <a href="{{ $url }}"><i class="mdi {{ $done ? 'mdi-check-circle' : 'mdi-circle-outline' }}" aria-hidden="true"></i>{{ $label }}</a>
                        @if ($done)<span class="sr-only">(tamamlandı)</span>@endif
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    @php($change = fn ($key) => $previous[$key] > 0 ? (int) round(($report[$key] / $previous[$key] - 1) * 100) : null)
    @include('admin.partials.kpis', ['kpis' => [
        ['Satış', money($report['total']).' ₺', $report['refunded'] > 0 ? money($report['refunded']).' ₺ iade edildi' : null, 'mdi-currency-try', $change('total')],
        ['Sipariş', $report['orders'], null, 'mdi-cart-outline', $change('orders')],
        ['Kazanç', money($report['earning']).' ₺', $change('earning') === null ? 'Satış ile alış fiyatı farkı' : null, 'mdi-chart-line', $change('earning')],
        ['Ziyaretçi', number_format($report['visitors'], 0, ',', '.'), null, 'mdi-account-outline', $change('visitors')],
    ]])

    <div class="cols-2-1">
        <div>
            @include('admin.partials.chart', ['key' => 'total', 'label' => 'Günlük ciro (₺)', 'type' => 'bar'])
            <x-panel title="Son siparişler" table>
                <x-slot:actions><a href="{{ route('admin.reports.sales') }}">Tümünü gör</a></x-slot:actions>
                @include('admin.reports.sales.table', ['sales' => $latest, 'compact' => true])
            </x-panel>
        </div>
        <div>
            <x-panel title="Yapılacaklar">
                @forelse ($todo as [$label, $count, $url, $icon])
                    <a class="todo" href="{{ $url }}"><i class="mdi {{ $icon }}" aria-hidden="true"></i>{{ $label }}<b>{{ $count }}</b></a>
                @empty
                    <p class="empty"><i class="mdi mdi-check-circle" aria-hidden="true"></i>Bekleyen iş yok.</p>
                @endforelse
            </x-panel>
            @include('admin.partials.chart', ['key' => 'visitors', 'label' => 'Günlük ziyaretçi', 'type' => 'line'])
            <x-panel title="En çok satanlar">
                <x-slot:actions><a href="{{ route('admin.analytics') }}">Analitik</a></x-slot:actions>
                @include('admin.analytics.bars', ['rows' => $report['top_sold']->take(5)->pluck('value', 'name')])
            </x-panel>
        </div>
    </div>
@endsection
