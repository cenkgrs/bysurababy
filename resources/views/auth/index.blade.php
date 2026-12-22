<!DOCTYPE html>
<html lang="tr">
<head>
    @include('partials.head')
</head>
<body>
    <div class="account-container">
        <div class="row">
            <div class="col-lg-12 text-center account-logo">
                <a href="{{ route('index') }}">@include('partials.logo')</a>
            </div>
        </div>

        <div class="account-form">
            <div class="account-form-header">
                <h3 class="text-center">{{ $title }}</h3>

                @if (session('success_message'))
                    <div class="alert alert-success">{{ session('success_message') }}</div>
                @endif
                @if (session('error_message'))
                    <div class="alert alert-danger">{{ session('error_message') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="account-form-body">
                    @yield('content')
                </div>
            </div>
        </div>
    </div>
</body>
</html>
