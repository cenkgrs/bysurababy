@php
    $page_title = $page_title ?? $title ?? setting('store_slogan');
    $full_title = $page_title === setting('store_name') ? $page_title : $page_title.' | '.setting('store_name');
    $meta_description = Str::limit(trim(preg_replace('/\s+/', ' ', ($meta_description ?? null) ?: (string) setting('store_description'))), 160);
    $share = ($share_image ?? null) ?: upload_url(setting('share_image')) ?: upload_url(setting('logo'));
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ $full_title }}</title>
@if ($meta_description)
    <meta name="description" content="{{ $meta_description }}">
    <meta property="og:description" content="{{ $meta_description }}">
@endif
<link rel="canonical" href="{{ url()->current() }}">
<link rel="icon" href="{{ upload_url(setting('favicon')) ?: asset('images/favicon.svg') }}">

<meta property="og:site_name" content="{{ setting('store_name') }}">
<meta property="og:title" content="{{ $page_title }}">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ url()->current() }}">
@if ($share)
    <meta property="og:image" content="{{ $share }}">
@endif
@if (setting('google_verification'))
    <meta name="google-site-verification" content="{{ setting('google_verification') }}">
@endif

<link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ @filemtime(public_path('css/style.css')) }}">
<link rel="stylesheet" href="{{ asset('vendor/font-awesome/css/font-awesome.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/mdi/css/materialdesignicons.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
<style>{!! \App\Support\Theme::css() !!}</style>

<script>
    window.Store = {
        tracking: {{ Js::from(['ga4' => setting('ga4_id') ?: null, 'gtm' => setting('gtm_id') ?: null, 'pixel' => setting('meta_pixel_id') ?: null]) }},
        routes: {{ Js::from(['add' => route('addToCart'), 'change' => route('changeProductQuantity'), 'remove' => route('removeFromCart'), 'search' => route('search'), 'favAdd' => route('addFavorite'), 'favRemove' => route('removeFavorite'), 'login' => route('login')]) }},
        events: []
    };
</script>
<script src="{{ asset('vendor/jquery.min.js') }}" defer></script>
<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}" defer></script>
<script src="{{ asset('js/store.js') }}?v={{ @filemtime(public_path('js/store.js')) }}" defer></script>
{!! setting('custom_head') !!}
