@php
    $user = auth()->user();
    $parts = $user ? preg_split('/\s+/', trim($user->name)) : [];
    $last = count($parts) > 1 ? array_pop($parts) : '';
@endphp
<section class="checkout-card">
    <header>
        <span aria-hidden="true">1</span>
        <div>
            <h2>{{ __('İletişim Bilgileri') }}</h2>
            <small>{{ __('Siparişinizle ilgili bilgiler bu adreslere gönderilir.') }}</small>
        </div>
    </header>
    <div class="row">
        <div class="col-lg-6 col-6 form-group">@include('partials.input', ['name' => 'contact[name]', 'label' => __('İsim'), 'value' => implode(' ', $parts), 'autocomplete' => 'given-name'])</div>
        <div class="col-lg-6 col-6 form-group">@include('partials.input', ['name' => 'contact[surname]', 'label' => __('Soyisim'), 'value' => $last, 'autocomplete' => 'family-name'])</div>
    </div>
    <div class="row mt-3">
        <div class="col-lg-6 col-12 form-group">@include('partials.input', ['name' => 'contact[email]', 'type' => 'email', 'label' => __('E-Posta'), 'value' => $user?->email, 'autocomplete' => 'email', 'max' => 150])</div>
        <div class="col-lg-6 col-12 form-group">@include('partials.input', ['name' => 'contact[phone]', 'type' => 'tel', 'label' => __('Telefon'), 'value' => $user?->phone, 'autocomplete' => 'tel', 'max' => 20])</div>
    </div>
</section>
