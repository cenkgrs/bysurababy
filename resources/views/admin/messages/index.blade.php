@extends('admin.index', ['title' => 'Mesajlar'])

@section('content')
    <x-panel>
        @forelse ($messages as $message)
            <article class="entry">
                <span class="avatar">{{ mb_strtoupper(mb_substr($message->name, 0, 1)) }}</span>
                <div>
                    <b>{{ $message->name }}</b>
                    @unless ($message->read_at)<span class="badge badge-primary">Yeni</span>@endunless
                    @if ($message->type === 'partner')<span class="badge badge-info">İş ortaklığı başvurusu</span>@endif
                    <br><small class="text-muted">{{ $message->created_at->format('d.m.Y H:i') }} · <a href="mailto:{{ $message->email }}">{{ $message->email }}</a> {{ $message->phone }}</small>
                    <p class="mt-2 mb-0 wrap">{!! nl2br(e($message->message)) !!}</p>
                </div>
                <form method="post" action="{{ route('admin.messages.delete', $message->id) }}" data-confirm="Mesaj silinsin mi?">
                    @csrf
                    <button class="btn btn-sm btn-outline-danger">Sil</button>
                </form>
            </article>
        @empty
            <p class="empty">Henüz mesaj yok.</p>
        @endforelse
        {{ $messages->links() }}
    </x-panel>
@endsection
