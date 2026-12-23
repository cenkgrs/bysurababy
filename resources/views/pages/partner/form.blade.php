@extends('index')

@section('content')
<div class="split">
    <div class="split-side">
        <h2>{{ __('Birlikte çalışalım') }}</h2>
        <p>{{ __('Formu doldurun, ekibimiz başvurunuzu inceleyip sizinle iletişime geçsin.') }}</p>
        @include('partials.contact_lines')
    </div>
        <form class="form-panel" method="POST" action="{{ route('partner-application') }}">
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
            <div class="d-grid">
                <button type="submit" class="btn primary-button">{{ __('Gönder') }}</button>
            </div>
        </form>
</div>
@endsection
