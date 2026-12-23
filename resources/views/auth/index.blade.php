<!DOCTYPE html>
<html lang="tr">
<head>
    @include('partials.head')
</head>
<body>
    <div class="auth-page">
        <div class="auth-side">
            <a href="{{ route('index') }}"><i class="fa fa-angle-left" aria-hidden="true"></i> {{ __('Mağazaya Dön') }}</a>
            <div>
                <h2>{{ setting('store_name') }}</h2>
                <p>{{ setting('store_slogan') }}</p>
                <ul>
                    <li><i class="mdi mdi-truck-outline" aria-hidden="true"></i> {{ __('Siparişlerinizi adım adım izleyin') }}</li>
                    <li><i class="mdi mdi-heart-outline" aria-hidden="true"></i> {{ __('Beğendiğiniz ürünleri saklayın') }}</li>
                    <li><i class="mdi mdi-map-marker-outline" aria-hidden="true"></i> {{ __('Adreslerinizle daha hızlı sipariş verin') }}</li>
                </ul>
            </div>
        </div>
        <main class="account-form">
            <a class="account-logo" href="{{ route('index') }}">@include('partials.logo')</a>
            <h1>{{ $title }}</h1>

            @if (session('success_message'))
                <div class="alert alert-success">{{ session('success_message') }}</div>
            @endif
            @if (session('error_message'))
                <div class="alert alert-danger">{{ session('error_message') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
