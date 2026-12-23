@extends('index')

@section('content')
    <div class="info-page">
        <nav class="side-nav" aria-label="{{ __('Bilgi sayfaları') }}">
            @foreach ($pages as $page)
                <a href="{{ route('seo', $page->slug) }}" @if ($page->slug === $slug) class="active" aria-current="page" @endif>{{ $page->title }}</a>
            @endforeach
        </nav>
        <div class="rich-text {{ $slug === 'sss' ? 'faq' : '' }}">{!! $text !!}</div>
    </div>
@endsection
