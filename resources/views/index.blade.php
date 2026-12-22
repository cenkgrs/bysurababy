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

        <div class="container mt2">

            @if (isset($title) && $title)
                <h1 class="h3 title-main">{{ $title }}</h1>
            @endif

            @include('partials.breadcrumbs')

            @include('partials.messages')

            @yield('content')
        </div>

    </div>

    @include('partials.footer')

    @include('partials.cookies')

    @stack('scripts')
</body>
</html>
