<!DOCTYPE html>
<html lang="tr">
<head>
    @include('partials.head')
    <meta name="robots" content="noindex">
</head>
<body class="demo-payment">
    <p class="demo-note"><i class="mdi mdi-flask-outline" aria-hidden="true"></i> {{ __('Deneme ekranı: para çekilmez, gerçek kart bilgisi girilmez. iyzico anahtarları girilince yerini iyzico ödeme sayfası alır.') }}</p>
    <main>@yield('content')</main>
</body>
</html>
