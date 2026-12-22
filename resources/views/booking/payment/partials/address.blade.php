@php($new = $addresses->isEmpty() || (old('_token') && ! old('address_id')))
<div class="col-lg-12">
    <div class="payment-address">
        <h5 class="mb1">{{ __("Teslimat Adresi") }}</h5>

        @if ($addresses->isNotEmpty())
            <select class="form-control" name="address_id" id="address" aria-label="{{ __('Teslimat Adresi') }}">
                @foreach ($addresses as $address)
                    <option value="{{ $address->id }}" @selected(old('address_id') == $address->id)>{{ $address->address_name }} - {{ $address->address }}, {{ $address->district }} / {{ $address->city }}</option>
                @endforeach
                <option value="" @selected($new)>{{ __('+ Yeni adres ekle') }}</option>
            </select>
        @endif

        <div id="new-address" class="form-panel" @if (! $new) hidden @endif>
            <div class="row">
                @auth
                    <div class="col-lg-12 mb-3">@include('partials.input', ['name' => 'address_name', 'label' => __('Adres Başlığı (ör. Ev, İş)'), 'required' => false])</div>
                @endauth
                <div class="col-6">@include('partials.input', ['name' => 'name', 'label' => __('Ad'), 'autocomplete' => 'shipping given-name'])</div>
                <div class="col-6">@include('partials.input', ['name' => 'surname', 'label' => __('Soyad'), 'autocomplete' => 'shipping family-name'])</div>
                <div class="col-6 mt-3">@include('partials.input', ['name' => 'phone', 'type' => 'tel', 'label' => __('Telefon'), 'autocomplete' => 'shipping tel', 'max' => 20])</div>
                <div class="col-6 mt-3">@include('partials.input', ['name' => 'zip_no', 'label' => __('Posta Kodu'), 'required' => false, 'autocomplete' => 'shipping postal-code', 'max' => 11])</div>
                <div class="col-6 mt-3">@include('partials.input', ['name' => 'city', 'label' => __('İl'), 'autocomplete' => 'shipping address-level1'])</div>
                <div class="col-6 mt-3">@include('partials.input', ['name' => 'district', 'label' => __('İlçe'), 'autocomplete' => 'shipping address-level2'])</div>
                <div class="col-lg-12 mt-3">
                    <label class="w-100 font-small">{{ __('Adres') }}
                        <textarea name="address" class="form-control mt-2" maxlength="500" data-required required placeholder="{{ __('Lütfen açık adresinizi giriniz...') }}">{{ old('address') }}</textarea>
                    </label>
                </div>
            </div>
        </div>
    </div>
</div>
