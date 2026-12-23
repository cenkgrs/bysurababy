@extends('admin.index', ['title' => 'Değerlendirmeler'])

@section('content')
    <x-panel table>
        <table>
            <thead><tr><th>Ürün</th><th>Üye</th><th>Puan</th><th>Yorum</th><th>Durum</th><th></th></tr></thead>
            <tbody>
                @forelse ($reviews as $review)
                    <tr>
                        <td data-label="Ürün"><b>{{ $review->product?->name ?? 'Silinmiş ürün' }}</b></td>
                        <td data-label="Üye">{{ $review->user?->name }}<small>{{ $review->created_at?->format('d.m.Y') }}</small></td>
                        <td data-label="Puan">@include('admin.partials.stars', ['rating' => $review->rating])</td>
                        <td data-label="Yorum" class="wrap">{{ $review->comment }}</td>
                        <td data-label="Durum"><span class="badge badge-{{ $review->st_waiting ? 'warning' : ($review->st_verified ? 'success' : 'secondary') }}">{{ $review->st_waiting ? 'Onay bekliyor' : ($review->st_verified ? 'Yayında' : 'Reddedildi') }}</span></td>
                        <td class="row-actions">
                            <form method="post" action="{{ route('admin.reviews.operate', $review->id) }}">
                                @csrf
                                @unless ($review->st_verified)<button class="btn btn-sm btn-success" name="operation" value="verified">Yayınla</button>@endunless
                                @unless ($review->st_denied)<button class="btn btn-sm btn-outline-secondary" name="operation" value="denied">Reddet</button>@endunless
                                <button class="btn btn-sm btn-outline-danger" name="operation" value="delete" data-confirm="Değerlendirme silinsin mi?">Sil</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Henüz değerlendirme yok.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $reviews->links() }}
    </x-panel>
@endsection
