<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Mağaza Kurulumu</title>
    <link rel="icon" href="{{ asset('images/favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap4.min.css') }}">
</head>
<body class="bg-light">
<main class="container py-5" style="max-width: 720px">
    <h1 class="h3 mb-3">Mağaza Kurulumu</h1>
    @php($ready = ! in_array(false, $requirements, true))

    @if (! $ready)
        <div class="alert alert-danger">
            <b>Sunucuda eksikler var.</b> Bunları tamamlayıp sayfayı yenileyin.
            <ul class="mb-0">
                @foreach ($requirements as $label => $ok)
                    @unless ($ok)<li>{{ $label }}</li>@endunless
                @endforeach
            </ul>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <form method="post" action="{{ route('install') }}" onsubmit="this.querySelector('button').disabled = true">
        @csrf
        <div class="card mb-3"><div class="card-body">
            <h2 class="h5">Veritabanı</h2>
            <p class="text-muted">Hosting panelinizden boş bir MySQL / MariaDB veritabanı oluşturun ve bilgilerini girin.</p>
            <div class="row">
                <div class="col-md-8"><x-field name="host" label="Sunucu" value="127.0.0.1" required /></div>
                <div class="col-md-4"><x-field name="port" label="Port" type="number" value="3306" required /></div>
                <div class="col-md-12"><x-field name="database" label="Veritabanı adı" required /></div>
                <div class="col-md-6"><x-field name="username" label="Kullanıcı adı" required /></div>
                <div class="col-md-6"><x-field name="password" label="Şifre" type="password" autocomplete="off" /></div>
            </div>
        </div></div>
        <div class="card mb-3"><div class="card-body">
            <h2 class="h5">Mağaza ve yönetici</h2>
            <x-field name="store_name" label="Mağaza adı" help="Sonradan panelden değiştirilebilir." required />
            <div class="row">
                <div class="col-md-6"><x-field name="admin_name" label="Yönetici adı" required /></div>
                <div class="col-md-6"><x-field name="admin_email" label="Yönetici e-postası" type="email" required /></div>
                <div class="col-md-6"><x-field name="admin_password" label="Yönetici şifresi" type="password" minlength="8" autocomplete="new-password" help="En az 8 hane" required /></div>
                <div class="col-md-6"><x-field name="admin_password_confirmation" label="Şifre (tekrar)" type="password" minlength="8" autocomplete="new-password" required /></div>
            </div>
            <label><input type="checkbox" name="demo" value="1" @checked(! $errors->any() || old('demo'))> Örnek ürün, banner ve blog yazılarını yükle</label>
        </div></div>
        <button class="btn btn-primary btn-lg" @disabled(! $ready)>Mağazayı Kur</button>
    </form>
</main>
</body>
</html>
