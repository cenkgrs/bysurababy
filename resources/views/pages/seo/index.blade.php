@extends('index')

@section('content')
    <div class="info-page">
        <nav class="side-nav side-nav-card" aria-label="{{ __('Bilgi sayfaları') }}">
            @foreach ($groups as $group => $links)
                @if ($links->isNotEmpty())
                    <b>{{ $group }}</b>
                    @foreach ($links as $link)
                        <a href="{{ route('seo', $link->slug) }}" @if ($link->slug === $page->slug) class="active" aria-current="page" @endif><i class="mdi {{ $link->icon }}" aria-hidden="true"></i>{{ $link->title }}</a>
                    @endforeach
                @endif
            @endforeach
            <b>{{ __('Yardım') }}</b>
            <a href="{{ route('contact') }}"><i class="mdi mdi-email-outline" aria-hidden="true"></i>{{ __('İletişim') }}</a>
        </nav>
        <div>
            @if (auth('admin')->check() && $page->missing_fields)
                <div class="admin-note">
                    <i class="mdi mdi-alert-outline" aria-hidden="true"></i>
                    <span>{{ __('Eksik mağaza bilgileri bu sayfada gösterilmiyor') }}: {{ implode(', ', $page->missing_fields) }}. <a href="{{ route('admin.settings', 'genel') }}">{{ __('Bilgileri girin') }}</a></span>
                </div>
            @endif
            <article class="info-doc rich-text {{ $page->slug === 'sss' ? 'faq' : '' }}">{!! $page->rendered_text !!}</article>
        </div>
    </div>
@endsection
