@extends('index')

@section('content')

<div class="account-container">
    <div class="row">
        <div class="col-lg-12 text-center account-logo">
            @include('partials.logo')
        </div>
    </div>

    <div class="account-form">
        <div class="account-form-header">
            <h3 class="text-center">{{ __('Başvuru Formu') }}</h3>
            <div class="account-form-body">
                <form method="POST" action="{{ route('partner-application') }}">
                    @csrf
                    <input type="text" name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
                    <div class="form-group mb-3">
                        <input type="text" placeholder="{{ __('Ad Soyad') }}" aria-label="{{ __('Ad Soyad') }}" class="form-control" name="name" value="{{ old('name') }}" required>
                    </div>
                    <div class="form-group mb-3">
                        <input type="tel" placeholder="{{ __('Telefon') }}" aria-label="{{ __('Telefon') }}" class="form-control" name="phone" value="{{ old('phone') }}" required>
                    </div>
                    <div class="form-group mb-3">
                        <input type="email" placeholder="{{ __('E-Posta') }}" aria-label="{{ __('E-Posta') }}" class="form-control" name="email" value="{{ old('email') }}" required>
                    </div>
                    <div class="form-group mb-3">
                        <textarea placeholder="{{ __('Mesajınız') }}" aria-label="{{ __('Mesajınız') }}" class="form-control" name="message" rows="3">{{ old('message') }}</textarea>
                    </div>
                    <div class="d-grid mx-auto">
                        <button type="submit" class="btn primary-button">{{ __('Gönder') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
