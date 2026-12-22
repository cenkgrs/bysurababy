@php
    $user = auth()->user();
    $parts = $user ? preg_split('/\s+/', trim($user->name)) : [];
    $last = count($parts) > 1 ? array_pop($parts) : '';
@endphp
<div class="col-lg-12 mb2">
    <h5>{{ __("İletişim Bilgileri") }}</h5>
    <small class="text-muted">{{ __("Siparişiniz ile ilgili güncellemeler bu iletişim adreslerine iletilecektir.") }}</small>

    <div class="form-panel">
        <div class="row">
            <div class="col-lg-6 col-6 form-group">@include('partials.input', ['name' => 'contact[name]', 'label' => __('İsim'), 'value' => implode(' ', $parts), 'autocomplete' => 'given-name'])</div>
            <div class="col-lg-6 col-6 form-group">@include('partials.input', ['name' => 'contact[surname]', 'label' => __('Soyisim'), 'value' => $last, 'autocomplete' => 'family-name'])</div>
        </div>
        <div class="row mt-3">
            <div class="col-lg-6 col-12 form-group">@include('partials.input', ['name' => 'contact[email]', 'type' => 'email', 'label' => __('E-Posta'), 'value' => $user?->email, 'autocomplete' => 'email', 'max' => 150])</div>
            <div class="col-lg-6 col-12 form-group">@include('partials.input', ['name' => 'contact[phone]', 'type' => 'tel', 'label' => __('Telefon'), 'value' => $user?->phone, 'autocomplete' => 'tel', 'max' => 20])</div>
        </div>
    </div>
</div>
