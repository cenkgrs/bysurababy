@extends('auth.index', ['title' => 'Yönetim Paneli Girişi'])

@section('content')
    <form method="POST" action="{{ route('admin.login') }}">
        @csrf
        <div class="form-group mb-3">
            <input type="email" placeholder="{{ __('E-Posta') }}" aria-label="{{ __('E-Posta') }}" id="email" class="form-control" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </div>

        <div class="form-group mb-3">
            <input type="password" placeholder="{{ __('Şifre') }}" aria-label="{{ __('Şifre') }}" id="password" class="form-control" name="password" autocomplete="current-password" required>
        </div>

        <div class="d-grid mx-auto">
            <button type="submit" class="btn primary-button">{{ __('Giriş yap') }}</button>
        </div>
    </form>
@endsection
