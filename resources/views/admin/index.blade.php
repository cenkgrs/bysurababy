<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Yönetim Paneli' }} | {{ setting('store_name') }}</title>

    <link rel="icon" href="{{ upload_url(setting('favicon')) ?: asset('images/favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/mdi/css/materialdesignicons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
    @stack('styles')

    <script src="{{ asset('vendor/jquery.min.js') }}" defer></script>
    <script>window.uploadUrl = "{{ route('admin.upload') }}";</script>
    @stack('scripts')
    <script src="{{ asset('js/admin.js') }}?v={{ @filemtime(public_path('js/admin.js')) }}" defer></script>
</head>
<body>
    <header class="mobile-bar">
        <button type="button" class="menu-toggle" aria-label="Menüyü aç"><i class="mdi mdi-menu"></i></button>
        <span>{{ setting('store_name') }}</span>
    </header>

    <div class="content">
        @include('admin.partials.aside')

        <div class="section main-section">
            @include('admin.partials.messages')

            @yield('content')
        </div>
    </div>
</body>
</html>
