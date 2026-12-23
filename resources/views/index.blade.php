<!DOCTYPE html>
<html lang="tr">
<head>
    @include('partials.head')
</head>
<body>
    @include('partials.navbar')

    <div class="alert-bar" role="status" aria-live="polite">
        <i class="fa fa-bell-o"></i>
        <span></span>
    </div>

    <div class="content">

        @include('partials.categories')

        @if (isset($title) && $title)
            <div class="page-head">
                <div class="container">
                    <div>
                        @include('partials.breadcrumbs')
                        <h1 class="page-title">{{ $title }}</h1>
                        @yield('head')
                    </div>
                    @isset($head_image)
                        <img src="{{ $head_image }}" alt="">
                    @endisset
                </div>
            </div>
        @endif

        <div class="container page-body">

            @if (! isset($title) || ! $title)
                @include('partials.breadcrumbs')
            @endif

            @include('partials.messages')

            @yield('content')
        </div>

    </div>

    @include('partials.footer')

    @include('partials.cookies')

    @stack('scripts')
</body>
</html>
