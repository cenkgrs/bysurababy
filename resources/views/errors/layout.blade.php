<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }}</title>
    {{-- Veritabanı veya ayarlar çalışmıyorken de açılabilsin diye mağaza verisi kullanılmaz. --}}
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: system-ui, sans-serif; color: #2b2b2e; background: #fafafa; text-align: center; }
        main { padding: 2rem; max-width: 480px; }
        h1 { font-size: 1.6rem; }
        a { display: inline-block; margin-top: 1rem; padding: .7rem 1.4rem; border-radius: 6px; background: #2b2b2e; color: #fff; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
        <a href="{{ url('/') }}">Ana sayfaya dön</a>
    </main>
</body>
</html>
