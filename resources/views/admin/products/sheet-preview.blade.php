@extends('admin.index', ['title' => 'Dosya Önizleme', 'back' => ['Excel ile Yükle / İndir', route('admin.products.sheet')]])
@php($types = ['new' => ['Yeni ürün', 'success'], 'variant' => ['Yeni seçenek', 'info'], 'update' => ['Güncelleme', 'primary'], 'error' => ['Hata', 'danger']])
@php($work = $counts['new'] + $counts['variant'] + $counts['update'])

@section('page-intro', $name.' dosyasında '.$total.' satır var. Henüz hiçbir şey kaydedilmedi.')

@section('content')
    <div class="kpis">
        @foreach (['new' => 'Yeni ürün', 'variant' => 'Yeni seçenek', 'update' => 'Güncellenecek', 'same' => 'Değişmeyen', 'error' => 'Hatalı'] as $key => $label)
            <div class="panel kpi"><div class="kpi-label">{{ $label }}</div><div class="kpi-value">{{ $counts[$key] }}</div></div>
        @endforeach
    </div>

    @if ($categories)
        <div class="alert alert-info">Açılacak kategoriler: {{ implode(', ', $categories) }}</div>
    @endif

    <x-panel class="sheet-run" data-url="{{ route('admin.products.sheet.apply', $token) }}" data-total="{{ $total }}" data-done="{{ route('admin.products') }}">
        @if ($work)
            <div class="sheet-start">
                <button type="button" class="btn btn-primary">{{ $work }} satırı kaydet</button>
                @if ($counts['error'])<span class="text-muted">Hatalı {{ $counts['error'] }} satır atlanır.</span>@endif
            </div>
            <progress max="{{ $total }}" value="0" hidden aria-label="İlerleme"></progress>
            <div class="sheet-result" role="status"></div>
        @else
            <p class="empty">{{ $counts['error'] ? 'Kaydedilecek satır yok. Hataları düzeltip dosyayı yeniden yükleyin.' : 'Dosya mağazadaki bilgilerle aynı, değişecek bir şey yok.' }}</p>
        @endif
    </x-panel>

    @if ($rows)
        <x-panel table>
            <table>
                <thead><tr><th class="num">Satır</th><th>Ürün</th><th>İşlem</th><th>Ayrıntı</th></tr></thead>
                <tbody>
                    @foreach (collect($rows)->sortBy(fn ($r) => $r['type'] === 'error' ? 0 : 1)->take(500) as $row)
                        <tr>
                            <td data-label="Satır" class="num">{{ $row['line'] }}</td>
                            <td data-label="Ürün"><b>{{ $row['code'] }}</b><small>{{ $row['title'] }}</small></td>
                            <td data-label="İşlem"><span class="badge badge-{{ $types[$row['type']][1] }}">{{ $types[$row['type']][0] }}</span></td>
                            <td data-label="Ayrıntı" class="wrap">{{ $row['text'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if (count($rows) > 500)<p class="empty">İlk 500 satır gösteriliyor, kaydederken {{ count($rows) }} satırın hepsi işlenir.</p>@endif
        </x-panel>
    @endif
@endsection
