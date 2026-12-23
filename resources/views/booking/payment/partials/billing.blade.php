@php($firm = old('is_company') === 'firm')
<section class="checkout-card">
    <header>
        <span aria-hidden="true">3</span>
        <div>
            <h2>{{ __('Fatura Bilgileri') }}</h2>
        </div>
        <div class="segmented" role="radiogroup" aria-label="{{ __('Fatura türü') }}">
            <label><input type="radio" name="is_company" value="individual" @checked(! $firm)><span>{{ __('Bireysel') }}</span></label>
            <label><input type="radio" name="is_company" value="firm" @checked($firm)><span>{{ __('Kurumsal') }}</span></label>
        </div>
    </header>
    <div class="checkout-extra" id="firm-informations" @if (! $firm) hidden @endif>
        <div class="row">
            <div class="col-lg-4 col-12">@include('partials.input', ['name' => 'billing[firm_name]', 'label' => __('Firma İsmi'), 'max' => 150])</div>
            <div class="col-lg-4 col-6">@include('partials.input', ['name' => 'billing[tax_authority]', 'label' => __('Vergi Dairesi')])</div>
            <div class="col-lg-4 col-6">@include('partials.input', ['name' => 'billing[tax_no]', 'label' => __('Vergi No'), 'max' => 11])</div>
        </div>
    </div>

    <label class="check-row">
        <input type="checkbox" name="billing_different" value="1" id="billing-different" @checked(old('billing_different'))>
        <span>{{ __('Fatura adresim teslimat adresinden farklı') }}</span>
    </label>

    <div class="checkout-extra" id="billing-address" @if (! old('billing_different')) hidden @endif>
        <div class="row">
            <div class="col-lg-4 col-6">@include('partials.input', ['name' => 'billing[name]', 'label' => __('İsim')])</div>
            <div class="col-lg-4 col-6">@include('partials.input', ['name' => 'billing[surname]', 'label' => __('Soyisim')])</div>
            <div class="col-lg-4 col-6">@include('partials.input', ['name' => 'billing[city]', 'label' => __('Şehir')])</div>
            <div class="col-lg-4 col-6 mt-3">@include('partials.input', ['name' => 'billing[district]', 'label' => __('İlçe')])</div>
            <div class="col-lg-4 col-6 mt-3">@include('partials.input', ['name' => 'billing[address]', 'label' => __('Fatura Adresi'), 'max' => 500])</div>
            <div class="col-lg-4 col-6 mt-3">@include('partials.input', ['name' => 'billing[zip_no]', 'label' => __('Posta Kodu'), 'required' => false, 'max' => 11])</div>
        </div>
    </div>
</section>
