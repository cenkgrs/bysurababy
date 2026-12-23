<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ $title ?? 'Yönetim Paneli' }} | {{ setting('store_name') }}</title>

<link rel="icon" href="{{ upload_url(setting('favicon')) ?: asset('images/favicon.svg') }}">
<link rel="stylesheet" href="{{ asset('vendor/bootstrap4.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/mdi/css/materialdesignicons.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
