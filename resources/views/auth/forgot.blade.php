@extends('auth.index')

@section('content')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="form-group mb-3">
            <input type="email" placeholder="{{ __('E-Posta') }}" aria-label="{{ __('E-Posta') }}" id="email" class="form-control" name="email" value="{{ old('email') }}" autocomplete="username" required>
        </div>
        <div class="d-grid mx-auto">
            <button type="submit" class="btn primary-button">{{ __('Sıfırlama Bağlantısı Gönder') }}</button>
        </div>
    </form>
@endsection
