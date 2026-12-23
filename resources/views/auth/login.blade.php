@extends('auth.index')

@section('content')
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="form-group mb-3">
            <input type="email" placeholder="{{ __('E-Posta') }}" aria-label="{{ __('E-Posta') }}" id="email" class="form-control" name="email" value="{{ old('email') }}" autocomplete="username" required>
        </div>
        <div class="form-group mb-3">
            <input type="password" placeholder="{{ __('Şifre') }}" aria-label="{{ __('Şifre') }}" id="password" class="form-control" name="password" autocomplete="current-password" required>
        </div>
        <div class="d-grid mx-auto">
            <button type="submit" class="btn primary-button">{{ __('Giriş yap') }}</button>
        </div>

        <div class="d-grid mx-auto mt-2">
            <a href="{{ route('register') }}" class="btn secondary-button">{{ __('Üye Ol') }}</a>
        </div>

        <div class="mt2 mb-3">
            <a class="color-primary" href="{{ route('password.request') }}">{{ __('Şifremi Unuttum') }}</a>
        </div>
    </form>
@endsection
