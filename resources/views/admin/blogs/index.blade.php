@extends('admin.index', ['title' => 'Blog'])

@section('page-actions')<a class="btn btn-primary" href="{{ route('admin.blogs.add') }}">Yazı Ekle</a>@endsection

@section('content')
    <x-panel table>
        <table>
            <thead><tr><th>Başlık</th><th>Adres</th><th>Tarih</th><th>Durum</th><th></th></tr></thead>
            <tbody>
                @forelse ($blogs as $blog)
                    <tr>
                        <td data-label="Başlık"><div class="item">@if ($blog->image_url)<img class="thumb" src="{{ $blog->image_url }}" alt="">@endif<b>{{ $blog->title }}</b></div></td>
                        <td data-label="Adres">{{ $blog->slug }}</td>
                        <td data-label="Tarih">{{ $blog->created_at?->format('d.m.Y') }}</td>
                        <td data-label="Durum"><span class="badge badge-{{ $blog->status ? 'success' : 'secondary' }}">{{ $blog->status ? 'Yayında' : 'Taslak' }}</span></td>
                        <td class="row-actions">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.blogs.edit', $blog->id) }}">Düzenle</a>
                            <form method="post" action="{{ route('admin.blogs.delete', $blog->id) }}" data-confirm="Yazı silinsin mi?">@csrf<button class="btn btn-sm btn-outline-danger">Sil</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Henüz yazı yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-panel>
@endsection
