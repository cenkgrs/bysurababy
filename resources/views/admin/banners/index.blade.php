@extends('admin.index', ['title' => 'Bannerlar'])

@section('page-intro')Alanlar ana sayfada bu sırayla görünür. Bir alanı tümüyle kapatmak için <a href="{{ route('admin.settings', 'anasayfa') }}">Ayarlar > Ana Sayfa</a>.@endsection

@section('content')
    @foreach (collect([null])->concat($banners) as $banner)
        @php($id = 'b'.($banner?->id ?? 'new'))
        @php($mine = $errors->any() && old('id') == $banner?->id)
        <details class="fold" @if ($mine) open @endif>
            <summary>
                @if ($banner)
                    <img src="{{ $banner->image_url }}" alt="" loading="lazy">
                    <span><b>{{ $banner->title ?: 'Başlıksız' }}</b><small>{{ \App\Models\Banners::SLOTS[$banner->slug] }}</small></span>
                    <span class="badge badge-{{ $banner->status ? 'success' : 'secondary' }}">{{ $banner->status ? 'Yayında' : 'Gizli' }}</span>
                @else
                    <span class="fold-icon"><i class="mdi mdi-plus" aria-hidden="true"></i></span><span><b>Yeni banner ekle</b><small>Aynı alana birden çok banner ekleyebilirsiniz</small></span>
                @endif
                <i class="mdi mdi-chevron-down" aria-hidden="true"></i>
            </summary>
            <form method="post" action="{{ route('admin.banners.save') }}" enctype="multipart/form-data">
                @csrf
                @if ($banner)<input type="hidden" name="id" value="{{ $banner->id }}">@endif
                @if ($banner)<img class="banner-preview" src="{{ $banner->image_url }}" alt="">@endif
                <div class="row">
                    <div class="col-lg-3"><x-field name="slug" :keep="$mine" :id="$id.'slug'" label="Yer" :value="$banner?->slug" :options="\App\Models\Banners::SLOTS" /></div>
                    <div class="col-lg-3"><x-field name="title" :keep="$mine" :id="$id.'title'" label="Başlık" :value="$banner?->title" help="Yazı gösterilmese de görme engelliler için okunur" /></div>
                    <div class="col-lg-4"><x-field name="link" :keep="$mine" :id="$id.'link'" label="Bağlantı" :value="$banner?->link" placeholder="/kategori/giyim" /></div>
                    <div class="col-lg-2"><x-field name="sort" :keep="$mine" :id="$id.'sort'" label="Sıra" type="number" :value="$banner?->sort ?? 0" /></div>
                    <div class="col-lg-5"><x-field name="subtitle" :keep="$mine" :id="$id.'subtitle'" label="Alt yazı" :value="$banner?->subtitle" /></div>
                    <div class="col-lg-3"><x-field name="button" :keep="$mine" :id="$id.'button'" label="Düğme yazısı" :value="$banner?->button" placeholder="Keşfet" /></div>
                    <div class="col-lg-4"><x-field name="text_style" :keep="$mine" :id="$id.'text_style'" label="Yazılar" :value="$banner?->text_style ?? 'dark'" :options="\App\Models\Banners::TEXT_STYLES" /></div>
                    <div class="col-lg-6"><x-field name="image" :keep="$mine" :id="$id.'image'" :label="$banner ? 'Görseli değiştir' : 'Görsel'" type="file" :required="! $banner" help="En çok 5 MB. Yazı üstte duracaksa görselin sol tarafını sade bırakın." /></div>
                    <div class="col-lg-6"><label class="check"><input type="checkbox" name="status" value="1" @checked($mine ? old('status') : ($banner?->status ?? true))> Sitede göster</label></div>
                </div>
                <button class="btn btn-primary">{{ $banner ? 'Kaydet' : 'Ekle' }}</button>
                @if ($banner)<button class="btn btn-outline-danger" formaction="{{ route('admin.banners.delete', $banner->id) }}" formnovalidate data-confirm="Banner silinsin mi?">Sil</button>@endif
            </form>
        </details>
    @endforeach

    <x-panel title="Önerilen görsel boyutları">
        <dl class="details wide">
            @foreach (\App\Models\Banners::SLOTS as $slot => $name)
                <dt>{{ $name }}</dt><dd>{{ \App\Models\Banners::SIZES[$slot] }}</dd>
            @endforeach
        </dl>
    </x-panel>
@endsection
