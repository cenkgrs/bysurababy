@php($code = isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500)
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }}</title>
    {{-- Veritabanı veya ayarlar çalışmıyorken de açılabilsin diye mağaza verisi kullanılmaz. --}}
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: system-ui, sans-serif; color: #24242a; background: #f3f6fa; text-align: center; }
        main { padding: 2rem; max-width: 480px; }
        .code { display: flex; justify-content: center; gap: .1em; font-size: clamp(6rem, 24vw, 10rem); font-weight: 800; line-height: 1; color: #1d4f91; }
        .code span:nth-child(2) { color: #d9480f; }
        h1 { font-size: 1.6rem; margin: 1.5rem 0 .5rem; }
        p { color: #5c5c66; }
        a { display: inline-block; margin-top: 1rem; padding: .8rem 1.6rem; border-radius: 8px; background: #1d4f91; color: #fff; text-decoration: none; font-weight: 600; }
        a:hover { background: #14233a; }
        @media (prefers-reduced-motion: no-preference) {
            .code span { animation: float 2.4s ease-in-out infinite; }
            .code span:nth-child(2) { animation-delay: .25s; }
            .code span:nth-child(3) { animation-delay: .5s; }
            @keyframes float { 50% { transform: translateY(-14px); } }
        }
    </style>
</head>
<body>
    <main>
        <div class="code" aria-hidden="true">@foreach (str_split((string) $code) as $digit)<span>{{ $digit }}</span>@endforeach</div>
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
        <a href="{{ url('/') }}">Ana sayfaya dön</a>
    </main>
</body>
</html>
