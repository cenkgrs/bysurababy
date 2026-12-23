@extends('admin.index', ['title' => 'Panel Kullanıcıları'])

@section('content')
    <div class="with-tabs">
    @include('admin.partials.settings_nav')
    <div>
    <x-panel title="Panel Kullanıcıları" table>
        <table>
            <thead><tr><th>İsim</th><th>E-posta</th><th></th></tr></thead>
            <tbody>
                @foreach ($panel_users as $user)
                    <tr>
                        <td data-label="İsim">{{ $user->name }}</td>
                        <td data-label="E-posta">{{ $user->email }}</td>
                        <td class="row-actions">
                            @if ($user->id !== auth('admin')->id())
                                <form method="post" action="{{ route('admin.panelUsers.delete', $user->id) }}" data-confirm="{{ $user->name }} panele artık giremeyecek. Silinsin mi?">@csrf<button class="btn btn-sm btn-outline-danger">Sil</button></form>
                            @else
                                <small class="text-muted">Siz</small>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-panel>

    <div class="row">
        <div class="col-lg-6">
            <x-panel title="Kullanıcı Ekle">
                <form method="post" action="{{ route('admin.panelUsers.add') }}">
                    @csrf
                    <x-field name="name" label="İsim" required />
                    <x-field name="email" label="E-posta" type="email" required />
                    <x-field name="password" id="new-password" label="Şifre" type="password" minlength="8" autocomplete="new-password" help="En az 8 hane" required />
                    <button class="btn btn-primary">Ekle</button>
                </form>
            </x-panel>
        </div>
        <div class="col-lg-6">
            <x-panel title="Şifremi Değiştir">
                <form method="post" action="{{ route('admin.panelUsers.password') }}">
                    @csrf
                    <x-field name="current_password" label="Mevcut şifre" type="password" autocomplete="current-password" required />
                    <x-field name="password" id="change-password" label="Yeni şifre" type="password" minlength="8" autocomplete="new-password" required />
                    <x-field name="password_confirmation" label="Yeni şifre (tekrar)" type="password" minlength="8" autocomplete="new-password" required />
                    <button class="btn btn-primary">Değiştir</button>
                </form>
            </x-panel>
        </div>
    </div>
    </div>
    </div>
@endsection
