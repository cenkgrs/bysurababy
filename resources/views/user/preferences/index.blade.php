@extends('user.layout')

@section('account')
    <form class="form-panel mt-0" method="post" action="{{ route('preferences.update') }}">
        @csrf
        <h6>{{ __('Üyelik Bilgilerim') }}</h6>
        <div class="row">
            <div class="col-lg-4 mt-2">@include('partials.input', ['name' => 'name', 'label' => __('Ad Soyad'), 'value' => $user->name, 'max' => 100])</div>
            <div class="col-lg-4 mt-2">@include('partials.input', ['name' => 'email', 'type' => 'email', 'label' => __('E-Posta'), 'value' => $user->email, 'max' => 150])</div>
            <div class="col-lg-4 mt-2">@include('partials.input', ['name' => 'phone', 'type' => 'tel', 'label' => __('Telefon'), 'value' => $user->phone, 'required' => false, 'max' => 20])</div>
        </div>
        <button class="btn primary-button mt-3">{{ __('Kaydet') }}</button>
    </form>

    <form class="form-panel mt2" method="post" action="{{ route('preferences.password') }}">
        @csrf
        <h6>{{ __('Şifre Değiştir') }}</h6>
        <div class="row">
            @foreach (['current_password' => ['Mevcut Şifre', 'current-password'], 'password' => ['Yeni Şifre', 'new-password'], 'password_confirmation' => ['Yeni Şifre (tekrar)', 'new-password']] as $field => [$label, $auto])
                <div class="col-lg-4 mt-2">
                    <label class="w-100 font-small">{{ __($label) }}
                        <input class="form-control" type="password" name="{{ $field }}" autocomplete="{{ $auto }}" required>
                    </label>
                </div>
            @endforeach
        </div>
        <button class="btn primary-button mt-3">{{ __('Şifreyi Değiştir') }}</button>
    </form>
@endsection
