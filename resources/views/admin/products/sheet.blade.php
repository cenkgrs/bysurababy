@extends('admin.index', ['title' => 'Excel ile Yükle / İndir', 'back' => ['Ürünler', route('admin.products')]])

@section('page-intro', 'Dosyayı indirin, Excel\'de düzenleyip geri yükleyin. Kaydetmeden önce nelerin değişeceğini görürsünüz.')

@section('content')
    <div class="cols-2-1">
        <div>
            <x-panel title="Dosya yükle">
                <form method="post" action="{{ route('admin.products.sheet.upload') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group">
                        <label for="sheet">Excel dosyası (.xlsx veya .csv)</label>
                        <input id="sheet" type="file" name="file" class="form-control-file" accept=".xlsx,.csv" required>
                    </div>
                    <button class="btn btn-primary">Yükle ve Önizle</button>
                </form>
            </x-panel>
            <x-panel title="Nasıl çalışır?">
                <ul class="plain-list">
                    <li>Her satır bir renk ve {{ mb_strtolower(setting('size_label')) }} seçeneğidir. Aynı ürün kodunu taşıyan satırlar tek ürün olur.</li>
                    <li>Boş bıraktığınız hücreye ve dosyada olmayan sütuna dokunulmaz. Stok güncellemek için ürün kodu veya barkod ile stok sütunu yeter.</li>
                    <li>Stok güncellerken dosyayı yeni indirin. Eski dosya, arada satılan adetleri geri getirir.</li>
                    <li>Dosyada olmayan ürünler silinmez. Satıştan kaldırmak için Durum sütununa "Kapalı" yazın.</li>
                    <li>Yeni ürün için ürün kodu, ürün adı, kategori ve satış fiyatı gerekir. Olmayan kategori kendiliğinden açılır.</li>
                    <li>Görsel sütunlarına fotoğrafın internet adresini yazarsanız fotoğraf indirilip ürüne eklenir.</li>
                </ul>
            </x-panel>
        </div>
        <x-panel title="Dosya indir">
            <div class="downloads">
                @foreach ([
                    ['stock', 'Stok ve fiyat listesi', 'Yalnızca stok, fiyat ve durum. Toplu güncelleme için en kısa yol.'],
                    ['products', 'Bütün ürünler', 'Açıklama ve görseller dahil bütün bilgiler.'],
                    ['template', 'Boş şablon', 'Yeni ürün eklemek için örnek satırlı dosya.'],
                ] as [$type, $title, $text])
                    <a href="{{ route('admin.products.sheet.download', $type) }}"><i class="mdi mdi-file-excel-outline" aria-hidden="true"></i><span><b>{{ $title }}</b><small>{{ $text }}</small></span></a>
                @endforeach
            </div>
        </x-panel>
    </div>
@endsection
