@section('page-actions')
    @if ($marketplace->active)
        @if ($marketplace->driver === 'deneme')
            <form method="post" action="{{ route('admin.marketplaces.action', ['deneme', 'siparis']) }}">@csrf<button class="btn btn-light">Deneme siparişi oluştur</button></form>
            <form method="post" action="{{ route('admin.marketplaces.action', ['deneme', 'iade']) }}">@csrf<button class="btn btn-light">Deneme iadesi oluştur</button></form>
        @endif
        <form method="post" action="{{ route('admin.marketplaces.action', [$marketplace->driver, 'esitle']) }}">@csrf<button class="btn btn-primary"><i class="mdi mdi-sync" aria-hidden="true"></i> Şimdi Eşitle</button></form>
    @endif
@endsection
<nav class="tabs" aria-label="{{ $marketplace->name }}">
    @foreach (['products' => 'Ürünler', 'categories' => 'Kategoriler', 'connection' => 'Bağlantı'] as $tab => $label)
        @if ($tab === 'connection' || $marketplace->connected)
            <a href="{{ route("admin.marketplaces.$tab", $marketplace->driver) }}" class="{{ request()->routeIs("admin.marketplaces.$tab", $tab === 'categories' ? 'admin.marketplaces.category' : '-') ? 'active' : '' }}">{{ $label }}</a>
        @endif
    @endforeach
</nav>
