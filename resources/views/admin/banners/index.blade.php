@extends('admin.index', ['title' => 'Bannerlar'])

@section('content')
    <x-panel title="Banner alanları" icon="mdi-view-dashboard-outline">
        <p class="mb-2">Alanlar ana sayfada bu sırayla görünür. Aynı alana birden çok banner ekleyebilirsiniz.</p>
        <ul class="mb-0">
            @foreach (\App\Models\Banners::SLOTS as $slot => $name)
                <li>{{ $name }}: önerilen görsel boyutu {{ \App\Models\Banners::SIZES[$slot] }}</li>
            @endforeach
        </ul>
        <p class="mt-2 mb-0">Bir alanı tümüyle kapatmak için <a href="{{ route('admin.settings', 'anasayfa') }}">Ayarlar > Ana Sayfa</a> bölümünü kullanın.</p>
    </x-panel>

    @foreach (collect([null])->concat($banners) as $banner)
        <x-panel :title="$banner ? \App\Models\Banners::SLOTS[$banner->slug].($banner->title ? ': '.$banner->title : '') : 'Yeni Banner'" icon="mdi-image-outline">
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
                    <div class="col-lg-3"><x-field name="title" :id="$id.'title'" label="Başlık" :value="$banner?->title" help="Yazı gösterilmese de görme engelliler için okunur" /></div>
                    <div class="col-lg-4"><x-field name="link" :id="$id.'link'" label="Bağlantı" :value="$banner?->link" placeholder="/kategori/giyim" /></div>
                    <div class="col-lg-2"><x-field name="sort" :id="$id.'sort'" label="Sıra" type="number" :value="$banner?->sort ?? 0" /></div>
                    <div class="col-lg-5"><x-field name="subtitle" :id="$id.'subtitle'" label="Alt yazı" :value="$banner?->subtitle" /></div>
                    <div class="col-lg-3"><x-field name="button" :id="$id.'button'" label="Düğme yazısı" :value="$banner?->button" placeholder="Keşfet" /></div>
                    <div class="col-lg-4"><x-field name="text_style" :id="$id.'text_style'" label="Yazılar" :value="$banner?->text_style ?? 'dark'" :options="\App\Models\Banners::TEXT_STYLES" /></div>
                    <div class="col-lg-6"><x-field name="image" :id="$id.'image'" :label="$banner ? 'Görseli değiştir' : 'Görsel'" type="file" :required="! $banner" help="En çok 5 MB. Yazı üstte duracaksa görselin sol tarafını sade bırakın." /></div>
                    <div class="col-lg-6"><label class="mt-4"><input type="checkbox" name="status" value="1" @checked($banner?->status ?? true)> Sitede göster</label></div>
                </div>
                <button class="btn btn-primary">{{ $banner ? 'Kaydet' : 'Ekle' }}</button>
                @if ($banner)<button class="btn btn-outline-danger" formaction="{{ route('admin.banners.delete', $banner->id) }}" formnovalidate data-confirm="Banner silinsin mi?">Sil</button>@endif
            </form>
        </x-panel>
    @endforeach
@endsection
