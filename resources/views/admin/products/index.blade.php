@extends('admin.index', ['title' => 'Ürünler'])

@section('content')
    <x-panel title="Filtrele">
        <form action="{{ route('admin.products') }}" method="get" class="row align-items-end">
            <div class="col-lg-3"><x-field name="code" label="Kod veya isim" :value="request('code')" /></div>
            <div class="col-lg-2"><x-field name="category" label="Kategori" :value="request('category')" :options="['' => 'Tümü'] + $categories->pluck('name', 'id')->all()" /></div>
            <div class="col-lg-2"><x-field name="sub_category" label="Alt Kategori" :value="request('sub_category')" :options="['' => 'Tümü'] + $sub_categories->pluck('name', 'id')->all()" /></div>
            @if (setting('show_gender'))
                <div class="col-lg-2"><x-field name="gender" label="Cinsiyet" :value="request('gender')" :options="['' => 'Tümü'] + \App\Models\Products::genders()" /></div>
            @endif
            <div class="col-lg-2"><x-field name="stock" label="Stok" :value="request('stock')" :options="['' => 'Tümü', 'out' => 'Stoğu biten']" /></div>
            <div class="col-lg-1"><div class="form-group"><button type="submit" class="btn btn-primary">Uygula</button></div></div>
        </form>
    </x-panel>

    <x-panel title="Ürünler" icon="mdi-cart-outline" table>
        <x-slot:actions><a class="btn btn-primary btn-sm" href="{{ route('admin.products.addProduct') }}">Ürün Ekle</a></x-slot:actions>
        <table>
            <thead>
                <tr>
                    <th></th>
                    <th>Kod</th>
                    <th>İsim</th>
                    <th>Kategori <br> Alt Kategori</th>
                    <th>Seçenek</th>
                    <th>Alış Fiyatı</th>
                    <th>Satış Fiyatı</th>
                    <th>Kazanç</th>
                    <th>Stok Adedi</th>
                    <th></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php($stock = $product->stock + $product->variants->sum('stock'))
                    <tr>
                        <td><img class="thumb" src="{{ $product->image_url }}" alt=""></td>
                        <td data-label="Kod">{{ $product->code }}</td>
                        <td data-label="İsim">{{ $product->name }}</td>
                        <td data-label="Kategori">{{ $product->category?->name }} <br> {{ $product->sub_category?->name }}</td>
                        <td data-label="Seçenek">{{ $product->variants->count() + 1 }}</td>
                        <td data-label="Alış Fiyatı">{{ money($product->price?->purchase_price) }} ₺</td>
                        <td data-label="Satış Fiyatı">{{ money($product->price?->sale_price) }} ₺</td>
                        <td data-label="Kazanç">{{ money($product->price?->sale_price - $product->price?->purchase_price) }} ₺</td>
                        <td data-label="Stok Adedi" class="{{ $stock <= 0 ? 'text-danger' : '' }}">{{ $stock }}</td>
                        <td data-label="Durum"><span class="badge badge-{{ $product->status ? 'success' : 'danger' }}">{{ $product->status ? 'Aktif' : 'Pasif' }}</span></td>
                        <td><a style="font-weight: 500" href="{{ route('admin.products.edit', $product->id) }}">Düzenle</a></td>
                    </tr>
                @empty
                    <tr><td colspan="11">Ürün bulunamadı.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $products->links() }}</div>
    </x-panel>
@endsection
