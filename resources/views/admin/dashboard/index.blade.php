@extends('admin.index', ['title' => 'Özet'])

@section('content')
    @if (collect($setup)->contains(fn ($s) => ! $s[1]))
        <x-panel title="Mağazayı yayına hazırlayın" icon="mdi-rocket-launch-outline">
            <ul class="setup">
                @foreach ($setup as [$label, $done, $url])
                    <li class="{{ $done ? 'done' : '' }}">
                        <i class="mdi {{ $done ? 'mdi-check-circle' : 'mdi-circle-outline' }}"></i>
                        <a href="{{ $url }}">{{ $label }}</a>
                        @if ($done)<span class="sr-only">(tamamlandı)</span>@endif
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    @if ($todo)
        <div class="todo">
            @foreach ($todo as [$label, $count, $url, $icon])
                <a class="card" href="{{ $url }}">
                    <span class="icon"><i class="mdi {{ $icon }} mdi-24px"></i></span>
                    <span><b>{{ $count }}</b> {{ $label }}</span>
                </a>
            @endforeach
        </div>
    @endif

    <p class="text-muted mb-2">Son 30 gün</p>
    @include('admin.partials.kpis', ['kpis' => [
        ['Satış Sayısı', $report['orders'], null],
        ['Satış', money($report['total']).' ₺', $report['refunded'] > 0 ? money($report['refunded']).' ₺ iade edildi' : null],
        ['Toplam Kazanç', money($report['earning']).' ₺', 'Satış fiyatı ile alış fiyatı farkı'],
        ['Ziyaretçi', number_format($report['visitors'], 0, ',', '.'), null],
    ]])

    @include('admin.partials.charts')

    <x-panel title="Son siparişler" icon="mdi-cart-outline" table>
        <x-slot:actions><a href="{{ route('admin.reports.sales') }}">Tümü</a></x-slot:actions>
        @include('admin.reports.sales.table', ['sales' => $latest])
    </x-panel>
@endsection
