@php($firm = old('is_company') === 'firm')
<div class="col-lg-12 mt2 mb2">

    <div class="row">
        <div class="col-lg-6 col-12">
            <h5> {{ __("Fatura Bilgileri") }}</h5>
        </div>
        <div class="col-lg-6 col-12 text-lg-end">
            <label class="me-3">{{ __('Bireysel') }}
                <input type="radio" name="is_company" value="individual" @checked(! $firm)>
            </label>
            <label>{{ __('Kurumsal') }}
                <input type="radio" name="is_company" value="firm" @checked($firm)>
            </label>
        </div>

        <div class="col-12">
            <label><input type="checkbox" name="billing_different" value="1" id="billing-different" @checked(old('billing_different'))> {{ __('Fatura adresim teslimat adresinden farklı') }}</label>
        </div>
    </div>

    <div class="form-panel" id="billing-address" @if (! old('billing_different')) hidden @endif>
        <div class="row">
            <div class="col-lg-4 col-6">@include('partials.input', ['name' => 'billing[name]', 'label' => __('İsim')])</div>
            <div class="col-lg-4 col-6">@include('partials.input', ['name' => 'billing[surname]', 'label' => __('Soyisim')])</div>
            <div class="col-lg-4 col-6">@include('partials.input', ['name' => 'billing[city]', 'label' => __('Şehir')])</div>
            <div class="col-lg-4 col-6 mt-3">@include('partials.input', ['name' => 'billing[district]', 'label' => __('İlçe')])</div>
            <div class="col-lg-4 col-6 mt-3">@include('partials.input', ['name' => 'billing[address]', 'label' => __('Fatura Adresi'), 'max' => 500])</div>
            <div class="col-lg-4 col-6 mt-3">@include('partials.input', ['name' => 'billing[zip_no]', 'label' => __('Posta Kodu'), 'required' => false, 'max' => 11])</div>
        </div>
    </div>

    <div class="form-panel" id="firm-informations" @if (! $firm) hidden @endif>
        <div class="row">
            <div class="col-lg-4 col-12">@include('partials.input', ['name' => 'billing[firm_name]', 'label' => __('Firma İsmi'), 'max' => 150])</div>
            <div class="col-lg-4 col-6">@include('partials.input', ['name' => 'billing[tax_authority]', 'label' => __('Vergi Dairesi')])</div>
            <div class="col-lg-4 col-6">@include('partials.input', ['name' => 'billing[tax_no]', 'label' => __('Vergi No'), 'max' => 11])</div>
        </div>
    </div>

</div>
