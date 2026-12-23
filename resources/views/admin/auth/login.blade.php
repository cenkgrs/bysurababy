<!DOCTYPE html>
<html lang="tr">
<head>
    @include('admin.partials.head', ['title' => 'Yönetim Paneli Girişi'])
</head>
<body class="login">
    <main>
        <span class="avatar">{{ mb_strtoupper(mb_substr(setting('store_name'), 0, 1)) }}</span>
        <h1>{{ setting('store_name') }}</h1>
        <p>Yönetim paneline giriş yapın</p>

        @include('admin.partials.messages')

        <form method="POST" action="{{ route('admin.login') }}">
            @csrf
            <x-field name="email" id="email" label="E-posta" type="email" autocomplete="username" autofocus required />
            <x-field name="password" id="password" label="Şifre" type="password" autocomplete="current-password" required />
            <button type="submit" class="btn btn-primary">Giriş yap</button>
        </form>
        <a href="{{ route('index') }}"><i class="mdi mdi-chevron-left" aria-hidden="true"></i> Mağazaya dön</a>
    </main>
</body>
</html>
