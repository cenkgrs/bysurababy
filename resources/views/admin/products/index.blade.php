@extends('admin.index', ['title' => 'Ürünler'])

@section('page-actions')
    <a class="btn btn-light" href="{{ route('admin.products.sheet') }}"><i class="mdi mdi-file-excel" aria-hidden="true"></i> Excel ile Yükle / İndir</a>
    <a class="btn btn-primary" href="{{ route('admin.products.addProduct') }}"><i class="mdi mdi-plus" aria-hidden="true"></i> Ürün Ekle</a>
@endsection

@section('content')
    <x-panel table>
        <form action="{{ route('admin.products') }}" method="get" class="filters">
            <input type="search" class="form-control wide" name="code" value="{{ request('code') }}" placeholder="Kod veya isim" aria-label="Kod veya isim">
            <select class="form-control" name="category" aria-label="Kategori">
                <option value="">Bütün kategoriler</option>
                @foreach ($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach
            </select>
            <select class="form-control" name="sub_category" aria-label="Alt kategori">
                <option value="">Bütün alt kategoriler</option>
                @foreach ($sub_categories as $sub)<option value="{{ $sub->id }}" @selected(request('sub_category') == $sub->id)>{{ $sub->name }}</option>@endforeach
            </select>
            @if (setting('show_gender'))
                <select class="form-control" name="gender" aria-label="Cinsiyet">
                    <option value="">Bütün cinsiyetler</option>
                    @foreach (\App\Models\Products::genders() as $key => $label)<option value="{{ $key }}" @selected(request('gender') === $key)>{{ $label }}</option>@endforeach
                </select>
            @endif
            <select class="form-control" name="stock" aria-label="Stok">
                <option value="">Bütün stoklar</option>
                <option value="out" @selected(request('stock') === 'out')>Stoğu biten</option>
            </select>
            <button class="btn btn-light">Filtrele</button>
        </form>
        <table>
            <thead><tr><th>Ürün</th><th>Kategori</th><th class="num">Seçenek</th><th class="num">Satış Fiyatı</th><th class="num">Alış Fiyatı</th><th class="num">Kazanç</th><th class="num">Stok</th><th>Durum</th><th></th></tr></thead>
            <tbody>
                @forelse ($products as $product)
                    @php($stock = $product->stock + $product->variants->sum('stock'))
                    <tr>
                        <td data-label="Ürün"><div class="item"><img class="thumb" src="{{ $product->image_url }}" alt=""><div><b>{{ $product->name }}</b><small>{{ $product->code }}</small></div></div></td>
                        <td data-label="Kategori">{{ $product->category?->name }}<small>{{ $product->sub_category?->name }}</small></td>
                        <td data-label="Seçenek" class="num">{{ $product->variants->count() + 1 }}</td>
                        <td data-label="Satış Fiyatı" class="num"><b>{{ money($product->price?->sale_price) }} ₺</b></td>
                        <td data-label="Alış Fiyatı" class="num">{{ money($product->price?->purchase_price) }} ₺</td>
                        <td data-label="Kazanç" class="num">{{ money($product->price?->sale_price - $product->price?->purchase_price) }} ₺</td>
                        <td data-label="Stok" class="num">@if ($stock <= 0)<span class="badge badge-danger">Bitti</span>@else{{ $stock }}@endif</td>
                        <td data-label="Durum"><span class="badge badge-{{ $product->status ? 'success' : 'secondary' }}">{{ $product->status ? 'Aktif' : 'Pasif' }}</span></td>
                        <td class="row-actions"><a href="{{ route('admin.products.edit', $product->id) }}">Düzenle</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">Ürün bulunamadı.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $products->links() }}
    </x-panel>
@endsection
