@extends('admin.index', ['title' => $product->exists ? $product->name : 'Ürün Ekle', 'back' => ['Ürünler', route('admin.products')]])
@include('admin.partials.editor')
@php($colors = collect(config('store.colors'))->map(fn ($c) => $c[0])->all())
@php($size = setting('size_label'))

@if ($product->exists)
    @section('page-tag')<span class="badge badge-{{ $product->status ? 'success' : 'secondary' }}">{{ $product->status ? 'Aktif' : 'Pasif' }}</span>@endsection
    @section('page-actions')<a class="btn btn-light" href="{{ route('product', $product->id) }}" target="_blank"><i class="mdi mdi-open-in-new" aria-hidden="true"></i> Sitede gör</a>@endsection
@endif

@section('content')
    <form action="{{ $product->exists ? route('admin.products.update', $product->id) : route('admin.products.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="cols-2-1">
            <div>
                <x-panel title="Genel Bilgiler">
                    <div class="row">
                        <div class="col-md-8"><x-field name="name" label="Ürün ismi" :value="$product->name" required /></div>
                        <div class="col-md-4"><x-field name="code" label="Ürün kodu" :value="$product->code" required /></div>
                        <div class="col-md-5"><x-field name="barcode" label="Barkod" :value="$product->barcode" maxlength="40" help="Pazaryerinde satmak için gerekir." /></div>
                        <div class="col-md-4"><x-field name="brand" label="Marka" :value="$product->brand" maxlength="100" /></div>
                        <div class="col-md-3"><x-field name="vat_rate" label="KDV" :value="$product->vat_rate" :options="['' => 'Belirtilmedi', 20 => '%20', 10 => '%10', 1 => '%1', 0 => '%0']" /></div>
                    </div>
                    <x-field name="short_description" label="Kısa açıklama" type="textarea" rows="2" maxlength="500" :value="$product->short_description" />
                    <x-field name="description" label="Açıklama" type="textarea" class="form-control editor" rows="8" :value="$product->description" />
                </x-panel>
            </div>
            <div>
                <x-panel title="Fiyat ve Stok">
                    <div class="row">
                        <div class="col-6"><x-field name="sale_price" label="Satış fiyatı (₺)" :value="$product->price?->sale_price" inputmode="decimal" required /></div>
                        <div class="col-6"><x-field name="stock" label="Stok adedi" type="number" min="0" :value="$product->stock" required /></div>
                        <div class="col-6"><x-field name="list_price" label="İndirimsiz fiyat (₺)" :value="$product->price?->list_price" inputmode="decimal" help="Üstü çizili gösterilir." /></div>
                        <div class="col-6"><x-field name="purchase_price" label="Alış fiyatı (₺)" :value="$product->price?->purchase_price" inputmode="decimal" help="Müşteri görmez." /></div>
                    </div>
                </x-panel>
                <x-panel title="Sınıflandırma">
                    @if ($categories->isEmpty())
                        <div class="alert alert-warning">Önce <a href="{{ route('admin.mainCategories') }}">bir kategori ekleyin</a>.</div>
                    @endif
                    <div class="row">
                        <div class="col-6"><x-field name="category" id="category" label="Kategori" :value="$product->category_id" :options="$categories->pluck('name', 'id')->all()" required><option value="">Seçin</option></x-field></div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="sub_category">Alt kategori</label>
                                <select class="form-control" name="sub_category" id="sub_category">
                                    <option value="">Yok</option>
                                    @foreach ($sub_categories as $sub)
                                        <option value="{{ $sub->id }}" data-category="{{ $sub->category_id }}" @selected(old('sub_category', $product->sub_category_id) == $sub->id)>{{ $sub->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-6"><x-field name="color" label="Renk" :value="$product->color" :options="['' => 'Yok'] + $colors" /></div>
                        <div class="col-6"><x-field name="age" :label="$size" :value="$product->age" /></div>
                        @if (setting('show_gender'))
                            <div class="col-6"><x-field name="gender" label="Cinsiyet" :value="$product->gender" :options="['' => 'Yok'] + \App\Models\Products::genders()" /></div>
                        @elseif ($product->gender)
                            <input type="hidden" name="gender" value="{{ $product->gender }}">
                        @endif
                        <div class="col-6"><x-field name="status" label="Durum" :value="$product->status" :options="[1 => 'Aktif', 0 => 'Pasif']" /></div>
                    </div>
                </x-panel>
                <x-panel title="Fotoğraf">
                    @if ($product->photo)<img class="preview" src="{{ $product->image_url }}" alt="Ana fotoğraf">@endif
                    <x-field name="image" label="Ana fotoğraf" type="file" help="Bütün ürünlerde aynı oranı kullanın (ör. 1200x900). En çok 5 MB." />
                    <x-field name="images[]" label="Ek fotoğraflar" type="file" multiple help="Birden fazla seçebilirsiniz." />
                </x-panel>
            </div>
        </div>
        <div class="save-bar"><button type="submit" class="btn btn-primary">Kaydet</button></div>
    </form>

    @if ($product->exists)
        @if ($product->images->isNotEmpty())
            <x-panel title="Ek fotoğraflar">
                <div class="d-flex flex-wrap">
                    @foreach ($product->images as $image)
                        <form class="mr-3 mb-3 text-center" method="post" action="{{ route('admin.products.image.delete', $image->id) }}" data-confirm="Fotoğraf silinsin mi?">
                            @csrf
                            <img class="preview" src="{{ upload_url($image->photo) }}" alt="">
                            <button class="btn btn-sm btn-outline-danger">Sil</button>
                        </form>
                    @endforeach
                </div>
            </x-panel>
        @endif

        <x-panel :title="'Renk ve '.$size.' Seçenekleri'" id="variants">
            <p class="text-muted">Yukarıdaki ürün ilk seçenektir. Her seçeneğin kendi stoğu ve fotoğrafı olur, fiyatı ortaktır.</p>
            @foreach ($product->variants->concat([null]) as $variant)
                <form class="variant" method="post" action="{{ route('admin.products.variant', $product->id) }}" enctype="multipart/form-data">
                    @csrf
                    @if ($variant)<input type="hidden" name="variant_id" value="{{ $variant->id }}">@endif
                    @if ($variant)
                        <img class="thumb" src="{{ $variant->image_url }}" alt="">
                    @else
                        <span class="thumb new"><i class="mdi mdi-plus"></i></span>
                    @endif
                    <select name="color" class="form-control" aria-label="Renk">
                        <option value="">Renk yok</option>
                        @foreach ($colors as $key => $label)
                            <option value="{{ $key }}" @selected($variant?->color === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input name="age" class="form-control" placeholder="{{ $size }}" aria-label="{{ $size }}" value="{{ $variant?->age }}">
                    <input name="stock" type="number" min="0" class="form-control" placeholder="Stok" aria-label="Stok" value="{{ $variant?->stock }}" required>
                    <input name="barcode" class="form-control" placeholder="Barkod" aria-label="Barkod" maxlength="40" value="{{ $variant?->barcode }}">
                    <input name="image" type="file" class="form-control-file" aria-label="Fotoğraf" accept="image/jpeg,image/png,image/webp,image/gif">
                    <span class="text-nowrap">
                        <button class="btn btn-sm btn-{{ $variant ? 'outline-primary' : 'primary' }}">{{ $variant ? 'Kaydet' : 'Ekle' }}</button>
                        @if ($variant)<button class="btn btn-sm btn-outline-danger" name="delete" value="1" data-confirm="Seçenek silinsin mi?">Sil</button>@endif
                    </span>
                </form>
            @endforeach
        </x-panel>

        @if ($others->isNotEmpty())
            <x-panel title="Birlikte alınabilecek ürünler">
                <form method="post" action="{{ route('admin.products.relatives', $product->id) }}">
                    @csrf
                    <p class="text-muted">Bu ürün sepetteyken önerilir. En çok 12 ürün seçin.</p>
                    <div class="check-list">
                        @foreach ($others as $other)
                            <label><input type="checkbox" name="relatives[]" value="{{ $other->id }}" @checked(in_array($other->id, $relatives))> {{ $other->name }} <small class="text-muted">{{ $other->code }}</small></label>
                        @endforeach
                    </div>
                    <button class="btn btn-primary mt-3">Kaydet</button>
                </form>
            </x-panel>
        @endif

        <form method="post" action="{{ route('admin.products.delete', $product->id) }}" data-confirm="Ürün bütün seçenekleriyle silinsin mi?">
            @csrf
            <button class="btn btn-outline-danger">Ürünü Sil</button>
        </form>
    @endif
@endsection
