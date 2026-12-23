@extends('admin.index', ['title' => 'Üyeler'])

@section('page-actions')
    <form method="get" class="inline-form">
        <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="İsim veya e-posta" aria-label="Üye ara">
        <button class="btn btn-light">Ara</button>
    </form>
@endsection

@section('content')
    <x-panel table>
        <table>
            <thead><tr><th>İsim</th><th>E-posta</th><th>Telefon</th><th>Üyelik Tarihi</th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td data-label="İsim"><div class="item"><span class="avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span><b>{{ $user->name }}</b></div></td>
                        <td data-label="E-posta">{{ $user->email }}</td>
                        <td data-label="Telefon">{{ $user->phone }}</td>
                        <td data-label="Üyelik Tarihi">{{ $user->created_at?->format('d.m.Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Üye bulunamadı.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $users->links() }}
    </x-panel>
@endsection
