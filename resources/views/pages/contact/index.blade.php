@extends('index')

@section('content')
    <div class="row mt2">
        <div class="col-lg-5">
            <div class="form-panel">
                @if ($text)
                    <div class="rich-text">{!! $text !!}</div>
                @endif
                @foreach (['contact_address' => 'mdi-map-marker-outline', 'contact_phone' => 'mdi-phone-outline', 'contact_email' => 'mdi-email-outline', 'working_hours' => 'mdi-clock-outline'] as $key => $icon)
                    @if (setting($key))
                        <p><i class="mdi {{ $icon }} color-primary mr1"></i>{!! nl2br(e(setting($key))) !!}</p>
                    @endif
                @endforeach
            </div>
        </div>
        <div class="col-lg-7">
            <form class="form-panel" method="post" action="{{ route('contact.send') }}">
                @csrf
                <input type="text" name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
                <h5>{{ __('Bize Yazın') }}</h5>
                <div class="row">
                    <div class="col-lg-6 mt-3"><input class="form-control" name="name" value="{{ old('name') }}" placeholder="{{ __('Ad Soyad') }}" aria-label="{{ __('Ad Soyad') }}" required></div>
                    <div class="col-lg-6 mt-3"><input class="form-control" type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('E-Posta') }}" aria-label="{{ __('E-Posta') }}" required></div>
                    <div class="col-lg-12 mt-3"><input class="form-control" type="tel" name="phone" value="{{ old('phone') }}" placeholder="{{ __('Telefon') }}" aria-label="{{ __('Telefon') }}"></div>
                    <div class="col-lg-12 mt-3"><textarea class="form-control" name="message" rows="5" placeholder="{{ __('Mesajınız') }}" aria-label="{{ __('Mesajınız') }}" required>{{ old('message') }}</textarea></div>
                </div>
                <button class="btn primary-button mt-3" type="submit">{{ __('Gönder') }}</button>
            </form>
        </div>
    </div>
@endsection
