@extends('admin.index', ['title' => $marketplace->name, 'back' => ['Pazaryerleri', route('admin.marketplaces')]])
@php($states = config('marketplaces.states'))

@section('content')
    @if (! $marketplace->active)<div class="alert alert-warning">Eşitleme kapalı. Seçtiğiniz ürünler <a href="{{ route('admin.marketplaces.connection', $marketplace->driver) }}">bağlantı</a> açılınca gönderilir.</div>
    @elseif ($marketplace->error)<div class="alert alert-warning">{{ $marketplace->error }}</div>@endif

    @if ($missing)
        <form class="alert alert-info barcode-help" method="post" action="{{ route('admin.marketplaces.action', [$marketplace->driver, 'barkod']) }}" data-confirm="{{ $missing }} seçeneğe barkod verilsin mi?">
            @csrf
            <span>{{ $missing }} seçeneğin barkodu yok. Üretici barkodu olan ürünlerde kutudakini yazın; olmayanlara mağaza içi barkod verebilirsiniz.</span>
            <button class="btn btn-sm btn-light">Eksiklere barkod ver</button>
        </form>
    @endif

    <x-panel table>
        @include('admin.marketplaces.tabs')
        <form method="get" class="filters">
            <input type="search" class="form-control wide" name="q" value="{{ request('q') }}" placeholder="Ürün adı, kodu veya barkodu" aria-label="Ürün adı, kodu veya barkodu">
            <select class="form-control" name="category" aria-label="Kategori">
                <option value="">Bütün kategoriler</option>
                @foreach ($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach
            </select>
            <select class="form-control" name="show" aria-label="Durum">
                @foreach (['' => 'Bütün ürünler', 'on' => 'Satışa açılanlar', 'off' => 'Açılmayanlar', 'problem' => "Sorunlu olanlar ($problems)"] as $key => $label)<option value="{{ $key }}" @selected(request('show') == $key)>{{ $label }}</option>@endforeach
            </select>
            <button class="btn btn-light">Filtrele</button>
        </form>
        <form method="post" action="{{ route('admin.marketplaces.products.save', $marketplace->driver) }}">
            @csrf
            <div class="bulk">
                <label class="check"><input type="checkbox" data-check-all> Sayfadakilerin hepsi</label>
                <button class="btn btn-sm btn-primary" name="operation" value="on">Satışa Aç</button>
                <button class="btn btn-sm btn-outline-danger" name="operation" value="off" data-confirm="Seçilen ürünler {{ $marketplace->name }} üzerinde satıştan kaldırılsın mı?">Satıştan Kaldır</button>
            </div>
            <table class="market-table">
                <thead><tr><th>Ürün</th><th>Mağaza</th><th class="num">Stok</th><th class="num">Fiyat</th><th>{{ $marketplace->name }}</th><th class="num">Giden Stok</th><th class="num">Giden Fiyat</th></tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        @php($all = collect([$product])->concat($product->variants))
                        @php($mine = $all->map(fn ($p) => $listings[$p->id] ?? null)->filter())
                        @php($on = $mine->contains('enabled', true))
                        <tr>
                            <td data-label="Ürün"><div class="item"><input type="checkbox" name="products[]" value="{{ $product->id }}" aria-label="{{ $product->name }}"><img class="thumb" src="{{ $product->image_url }}" alt="" loading="lazy"><div><a href="{{ route('admin.products.edit', $product->id) }}"><b>{{ $product->name }}</b></a><small>{{ $product->code }} · {{ $product->sub_category?->name ?? $product->category?->name }}{{ $all->count() > 1 ? ' · '.$all->count().' seçenek' : '' }}</small></div></div></td>
                            <td data-label="Mağaza"><span class="badge badge-{{ $product->status ? 'success' : 'secondary' }}">{{ $product->status ? 'Açık' : 'Kapalı' }}</span></td>
                            <td data-label="Stok" class="num">{{ $all->sum('stock') }}</td>
                            <td data-label="Fiyat" class="num">{{ money($product->price?->sale_price) }} ₺</td>
                            <td data-label="{{ $marketplace->name }}" class="wrap">
                                @if ($mine->isEmpty())
                                    <span class="text-muted">Gönderilmiyor</span>
                                @else
                                    <div>
                                        @foreach ($mine->groupBy('shown_state') as $state => $group)
                                            <span class="badge badge-{{ $states[$state][1] }}">{{ $states[$state][0] }}{{ $mine->count() > 1 ? ' '.$group->count() : '' }}</span>
                                        @endforeach
                                        @foreach ($mine->whereNotNull('message')->groupBy('message')->take(3) as $message => $group)
                                            <small>{{ $message }}@if ($group->count() < $mine->count()) ({{ $all->whereIn('id', $group->pluck('product_id'))->map->variant_text->filter()->take(4)->implode(', ') }})@endif</small>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td data-label="Giden Stok" class="num">{{ $mine->whereNotNull('sent_stock')->isEmpty() ? '-' : $mine->sum('sent_stock') }}</td>
                            <td data-label="Giden Fiyat" class="num">{{ ($sent = $mine->firstWhere('sent_price', '!=', null)) ? money($sent->sent_price).' ₺' : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Ürün yok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </form>
        {{ $products->links() }}
    </x-panel>
@endsection
