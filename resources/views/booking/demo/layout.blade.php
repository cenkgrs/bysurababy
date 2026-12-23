<!DOCTYPE html>
<html lang="tr">
<head>
    @include('partials.head')
    <meta name="robots" content="noindex">
</head>
<body class="demo-payment">
    <p class="demo-note"><i class="mdi mdi-flask-outline" aria-hidden="true"></i> {{ __('Deneme ekranı: para çekilmez, gerçek kart bilgisi girilmez. iyzico anahtarları girilince yerini iyzico ödeme sayfası alır.') }}</p>
    <header class="pay-header">
        <div class="container">
            @include('partials.logo')
            <span><i class="mdi mdi-lock" aria-hidden="true"></i> {{ __('Güvenli Ödeme') }}</span>
        </div>
    </header>
    <main class="container">
        @include('booking.steps', ['step' => 1])
        @yield('content')
    </main>
</body>
</html>
