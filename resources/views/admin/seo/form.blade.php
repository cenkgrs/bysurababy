@extends('admin.index', ['title' => $page->title ?? 'Sayfa Ekle'])
@include('admin.partials.editor')

@section('content')
    <x-panel :title="$page->exists ? 'Sayfayı Düzenle' : 'Sayfa Ekle'" icon="mdi-file-document-edit-outline">
        @if (in_array($page->slug, ['mesafeli-satis-sozlesmesi', 'on-bilgilendirme-formu', 'iptal-ve-iade', 'gizlilik-ve-kvkk', 'cerez-politikasi']))
            <div class="alert alert-warning">Bu metin örnek bir şablondur. Yayına almadan önce hukuk danışmanınıza kontrol ettirin.</div>
        @endif
        <form method="post" action="{{ route('admin.seo.save') }}">
            @csrf
            @if ($page->exists)<input type="hidden" name="id" value="{{ $page->id }}">@endif
            <div class="row">
                <div class="col-lg-6"><x-field name="title" label="Başlık" :value="$page->title" required /></div>
                <div class="col-lg-6"><x-field name="slug" label="Adres" :value="$page->slug" :readonly="in_array($page->slug, $fixed)" help="Boş bırakılırsa başlıktan oluşturulur." /></div>
            </div>
            <x-field name="description" label="Arama sonucu açıklaması" type="textarea" rows="2" maxlength="300" :value="$page->description" />
            <x-field name="text" label="İçerik" type="textarea" class="form-control editor" rows="14" :value="$page->text" />
            <p class="text-muted">Metinde şu alanlar mağaza bilgilerinizle kendiliğinden dolar: {magaza_adi} {unvan} {adres} {telefon} {eposta} {kep} {vergi} {mersis} {site} {iade_suresi} {kargo_ucreti} {kargo_suresi} {tarih}</p>
            <button class="btn btn-primary">Kaydet</button>
        </form>
    </x-panel>
@endsection
