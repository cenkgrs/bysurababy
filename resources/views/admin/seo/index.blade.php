@extends('admin.index', ['title' => 'Sayfalar'])

@section('content')
    <x-panel title="Sayfalar" icon="mdi-file-document-outline" table>
        <x-slot:actions><a class="btn btn-primary btn-sm" href="{{ route('admin.seo.add') }}">Sayfa Ekle</a></x-slot:actions>
        <table>
            <thead><tr><th>Başlık</th><th>Adres</th><th>Son Güncelleme</th><th></th></tr></thead>
            <tbody>
                @foreach ($seo_pages as $page)
                    <tr>
                        <td data-label="Başlık">{{ $page->title }}</td>
                        <td data-label="Adres"><a href="{{ $page->slug === 'contact' ? route('contact') : route('seo', $page->slug) }}" target="_blank">{{ $page->slug }}</a></td>
                        <td data-label="Son Güncelleme">{{ $page->updated_at?->format('d.m.Y') }}</td>
                        <td class="row-actions">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.seo.edit', $page->id) }}">Düzenle</a>
                            @unless (in_array($page->slug, $fixed))
                                <form method="post" action="{{ route('admin.seo.delete', $page->id) }}" data-confirm="Sayfa silinsin mi?">@csrf<button class="btn btn-sm btn-outline-danger">Sil</button></form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-panel>
@endsection
