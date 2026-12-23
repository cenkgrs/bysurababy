@php($name = $sub ? 'Alt Kategori' : 'Kategori')
@extends('admin.index', ['title' => 'Kategoriler'])

@section('content')
    <nav class="tabs standalone" aria-label="Kategori türü">
        <a href="{{ route('admin.mainCategories') }}" class="{{ $sub ? '' : 'active' }}">Ana Kategoriler</a>
        <a href="{{ route('admin.subCategories') }}" class="{{ $sub ? 'active' : '' }}">Alt Kategoriler</a>
    </nav>
    <div class="cols-form">
    <x-panel :title="$edit ? $name.' Düzenle' : $name.' Ekle'">
        <form method="post" action="{{ route($sub ? 'admin.subCategories.save' : 'admin.mainCategories.save') }}" enctype="multipart/form-data">
            @csrf
            @if ($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
            <x-field name="name" label="İsim" :value="$edit?->name" required />
                @if ($sub)
                    <x-field name="main_category" label="Ana kategori" :value="$edit?->category_id" :options="$categories->pluck('name', 'id')->all()" required />
                @else
                    <x-field name="image" label="Görsel" type="file" help="Ana sayfadaki yuvarlakta görünür. Boşsa ilk ürünün fotoğrafı kullanılır." />
                @endif
                <x-field name="rating" label="Sıra" type="number" :value="$edit?->rating ?? 0" help="Küçük olan önce" />
            <button class="btn btn-primary">Kaydet</button>
            @if ($edit)<a class="btn btn-light" href="{{ url()->current() }}">Vazgeç</a>@endif
        </form>
    </x-panel>

    <x-panel table>
        <table>
            <thead><tr>@unless ($sub)<th></th>@endunless<th>İsim</th>@if ($sub)<th>Ana Kategori</th>@endif<th>Adres</th><th>Sıra</th><th></th></tr></thead>
            <tbody>
                @forelse ($list as $category)
                    <tr>
                        @unless ($sub)<td>@if ($category->photo)<img class="thumb" src="{{ upload_url($category->photo) }}" alt="">@endif</td>@endunless
                        <td data-label="İsim">{{ $category->name }}</td>
                        @if ($sub)<td data-label="Ana Kategori">{{ $category->category?->name }}</td>@endif
                        <td data-label="Adres">{{ $category->slug }}</td>
                        <td data-label="Sıra">{{ $category->rating }}</td>
                        <td class="row-actions">
                            <a class="btn btn-sm btn-outline-primary" href="{{ url()->current() }}?edit={{ $category->id }}">Düzenle</a>
                            <form method="post" action="{{ route($sub ? 'admin.subCategories.delete' : 'admin.mainCategories.delete', $category->id) }}" data-confirm="{{ $category->name }} silinsin mi?">
                                @csrf
                                <button class="btn btn-sm btn-outline-danger">Sil</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Henüz kayıt yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-panel>
    </div>
@endsection
