@extends('auth.index')

@section('content')
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="form-group mb-3">
            <input type="text" placeholder="{{ __('İsim Soyisim') }}" aria-label="{{ __('İsim Soyisim') }}" id="name" class="form-control" name="name" value="{{ old('name') }}" autocomplete="name" required>
        </div>
        <div class="form-group mb-3">
            <input type="email" placeholder="{{ __('E-Posta') }}" aria-label="{{ __('E-Posta') }}" id="email" class="form-control" name="email" value="{{ old('email') }}" autocomplete="username" required>
        </div>
        <div class="form-group mb-3">
            <input type="password" placeholder="{{ __('Şifre (en az 8 hane)') }}" aria-label="{{ __('Şifre (en az 8 hane)') }}" id="password" class="form-control" name="password" minlength="8" autocomplete="new-password" required>
        </div>
        <div class="d-grid mx-auto">
            <button type="submit" class="btn primary-button">{{ __('Üye Ol') }}</button>
        </div>

        <p class="mt-3 font-small">{{ __('Üye olarak') }} <a class="color-primary" href="{{ route('seo', 'gizlilik-ve-kvkk') }}" target="_blank">{{ __('Gizlilik ve KVKK metnini') }}</a> {{ __('okuduğunuzu kabul edersiniz.') }}</p>
    </form>
@endsection
