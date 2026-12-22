@extends('admin.index', ['title' => $blog->exists ? $blog->title : 'Yazı Ekle'])
@include('admin.partials.editor')

@section('content')
    <x-panel :title="$blog->exists ? 'Yazıyı Düzenle' : 'Yazı Ekle'" icon="mdi-text-box-plus">
        <form method="post" action="{{ route('admin.blogs.save') }}" enctype="multipart/form-data">
            @csrf
            @if ($blog->exists)<input type="hidden" name="id" value="{{ $blog->id }}">@endif
            <div class="row">
                <div class="col-lg-6"><x-field name="title" label="Başlık" :value="$blog->title" required /></div>
                <div class="col-lg-4"><x-field name="slug" label="Adres" :value="$blog->slug" help="Boş bırakılırsa başlıktan oluşturulur." /></div>
                <div class="col-lg-2"><x-field name="status" label="Durum" :value="$blog->status" :options="[1 => 'Yayında', 0 => 'Taslak']" /></div>
            </div>
            <x-field name="description" label="Kısa açıklama" type="textarea" rows="2" maxlength="500" :value="$blog->description" />
            @if ($blog->image_url)<img class="preview" src="{{ $blog->image_url }}" alt="">@endif
            <x-field name="image" label="Kapak görseli" type="file" help="16:9 oranında, en çok 5 MB." />
            <x-field name="text" label="İçerik" type="textarea" class="form-control editor" rows="12" :value="$blog->text" />
            <button class="btn btn-primary">Kaydet</button>
        </form>
    </x-panel>
@endsection
