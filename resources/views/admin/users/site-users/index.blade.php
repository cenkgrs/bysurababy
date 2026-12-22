@extends('admin.index', ['title' => 'Üyeler'])

@section('content')
    <x-panel title="Üyeler" icon="mdi-account" table>
        <x-slot:actions>
            <form method="get" class="d-flex">
                <input class="form-control form-control-sm mr-2" type="search" name="q" value="{{ request('q') }}" placeholder="İsim veya e-posta" aria-label="Üye ara">
                <button class="btn btn-sm btn-primary">Ara</button>
            </form>
        </x-slot:actions>
        <table>
            <thead><tr><th>ID</th><th>İsim</th><th>E-posta</th><th>Telefon</th><th>Üyelik Tarihi</th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td data-label="ID">{{ $user->id }}</td>
                        <td data-label="İsim">{{ $user->name }}</td>
                        <td data-label="E-posta">{{ $user->email }}</td>
                        <td data-label="Telefon">{{ $user->phone }}</td>
                        <td data-label="Üyelik Tarihi">{{ $user->created_at?->format('d.m.Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Üye bulunamadı.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $users->links() }}</div>
    </x-panel>
@endsection
