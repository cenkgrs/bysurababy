<!DOCTYPE html>
<html lang="tr">
<head>
    @include('admin.partials.head')
    @stack('styles')

    <script src="{{ asset('vendor/jquery.min.js') }}" defer></script>
    <script>window.uploadUrl = "{{ route('admin.upload') }}";</script>
    @stack('scripts')
    <script src="{{ asset('js/admin.js') }}?v={{ @filemtime(public_path('js/admin.js')) }}" defer></script>
</head>
<body>
    @include('admin.partials.aside')

    <div class="main">
        @include('admin.partials.topbar')

        <main class="page">
            <header class="page-head">
                <div>
                    @isset($back)<a class="page-back" href="{{ $back[1] }}"><i class="mdi mdi-chevron-left" aria-hidden="true"></i>{{ $back[0] }}</a>@endisset
                    <h1>{{ $title }} @yield('page-tag')</h1>
                    @hasSection('page-intro')<p>@yield('page-intro')</p>@endif
                </div>
                <div class="page-actions">@yield('page-actions')</div>
            </header>

            @include('admin.partials.messages')

            @yield('content')
        </main>
    </div>
</body>
</html>
