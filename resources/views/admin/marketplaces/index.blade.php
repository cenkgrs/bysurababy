@extends('admin.index', ['title' => 'Pazaryerleri'])

@section('page-intro', 'Ürün, stok, fiyat ve satış durumu mağazadan pazaryerlerine gider; oradaki siparişler ve iadeler bu panele gelir.')

@section('content')
    <div class="markets">
        @foreach ($marketplaces as $driver => $m)
            @php($count = $states[$m->id] ?? collect())
            <x-panel class="market">
                <div class="market-head">
                    <span class="fold-icon">{{ mb_substr($m->name, 0, 1) }}</span>
                    <div><h2>{{ $m->name }}</h2><small class="text-muted">{{ $m->active ? ($m->synced_at ? 'Son eşitleme '.$m->synced_at->diffForHumans() : 'İlk eşitleme bekleniyor') : 'Bağlı değil' }}</small></div>
                    <span class="badge badge-{{ ! $m->active ? 'secondary' : ($m->error ? 'danger' : 'success') }}">{{ ! $m->active ? 'Kapalı' : ($m->error ? 'Sorun var' : 'Çalışıyor') }}</span>
                </div>
                @if ($m->error && $m->active)<p class="alert alert-warning">{{ $m->error }}</p>@endif
                @if ($m->exists && $m->connected)
                    <dl class="market-stats">
                        <div><dt>Satışta</dt><dd>{{ $count['active'] ?? 0 }}</dd></div>
                        <div><dt>Bekleyen</dt><dd>{{ ($count['new'] ?? 0) + ($count['sent'] ?? 0) + ($count['pending'] ?? 0) }}</dd></div>
                        <div><dt>Sorunlu</dt><dd>{{ ($count['error'] ?? 0) + ($count['rejected'] ?? 0) }}</dd></div>
                        <div><dt>Açık sipariş</dt><dd>{{ $orders[$m->id] ?? 0 }}</dd></div>
                    </dl>
                    <div class="market-actions">
                        <a class="btn btn-primary" href="{{ route('admin.marketplaces.products', $driver) }}">Ürünler</a>
                        <a class="btn btn-light" href="{{ route('admin.marketplaces.categories', $driver) }}">Kategoriler</a>
                        <a class="btn btn-light" href="{{ route('admin.marketplaces.connection', $driver) }}">Bağlantı</a>
                    </div>
                @else
                    <div class="market-actions"><a class="btn btn-primary" href="{{ route('admin.marketplaces.connection', $driver) }}">Bağla</a></div>
                @endif
            </x-panel>
        @endforeach
    </div>
@endsection
