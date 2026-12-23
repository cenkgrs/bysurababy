@extends('auth.index')

@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="form-group mb-3">
            <input type="email" placeholder="{{ __('E-Posta') }}" aria-label="{{ __('E-Posta') }}" id="email" class="form-control" name="email" value="{{ old('email', $email) }}" autocomplete="username" required>
        </div>
        <div class="form-group mb-3">
            <input type="password" placeholder="{{ __('Yeni Şifre') }}" aria-label="{{ __('Yeni Şifre') }}" id="password" class="form-control" name="password" minlength="8" autocomplete="new-password" required>
        </div>
        <div class="form-group mb-3">
            <input type="password" placeholder="{{ __('Yeni Şifre (tekrar)') }}" aria-label="{{ __('Yeni Şifre (tekrar)') }}" id="password_confirmation" class="form-control" name="password_confirmation" minlength="8" autocomplete="new-password" required>
        </div>
        <div class="d-grid mx-auto">
            <button type="submit" class="btn primary-button">{{ __('Şifreyi Yenile') }}</button>
        </div>
    </form>
@endsection
