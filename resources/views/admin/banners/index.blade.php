@extends('admin.index', ['title' => 'Bannerlar'])

@section('content')
    @foreach ($banners->concat([null]) as $banner)
        <x-panel :title="$banner ? ($banner->title ?: 'Banner') : 'Yeni Banner'" icon="mdi-image-outline">
            @if ($banner)
                <x-slot:actions><span class="badge badge-{{ $banner->status ? 'success' : 'secondary' }}">{{ $banner->status ? 'Yayında' : 'Gizli' }}</span></x-slot:actions>
                <img class="banner-preview" src="{{ $banner->image_url }}" alt="">
            @endif
            <form method="post" action="{{ route('admin.banners.save') }}" enctype="multipart/form-data">
                @csrf
                @if ($banner)<input type="hidden" name="id" value="{{ $banner->id }}">@endif
                @php($id = 'b'.($banner?->id ?? 'new'))
                <div class="row">
                    <div class="col-lg-3"><x-field name="slug" :id="$id.'slug'" label="Yer" :value="$banner?->slug" :options="\App\Models\Banners::SLOTS" /></div>
                    <div class="col-lg-3"><x-field name="title" :id="$id.'title'" label="Başlık" :value="$banner?->title" help="Görme engelliler için açıklama" /></div>
                    <div class="col-lg-4"><x-field name="link" :id="$id.'link'" label="Bağlantı" :value="$banner?->link" placeholder="/kategori/giyim" /></div>
                    <div class="col-lg-2"><x-field name="sort" :id="$id.'sort'" label="Sıra" type="number" :value="$banner?->sort ?? 0" /></div>
                    <div class="col-lg-6"><x-field name="image" :id="$id.'image'" :label="$banner ? 'Görseli değiştir' : 'Görsel'" type="file" :required="! $banner" help="Üst banner için 1920x600, alt banner için 1920x300 önerilir. En çok 5 MB." /></div>
                    <div class="col-lg-6"><label class="mt-4"><input type="checkbox" name="status" value="1" @checked($banner?->status ?? true)> Sitede göster</label></div>
                </div>
                <button class="btn btn-primary">{{ $banner ? 'Kaydet' : 'Ekle' }}</button>
                @if ($banner)<button class="btn btn-outline-danger" formaction="{{ route('admin.banners.delete', $banner->id) }}" formnovalidate data-confirm="Banner silinsin mi?">Sil</button>@endif
            </form>
        </x-panel>
    @endforeach
@endsection
