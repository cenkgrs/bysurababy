<div class="modal fade" id="addAddressModal" tabindex="-1" aria-labelledby="addAddressModalLabel" aria-hidden="true" @if ($errors->address->any()) data-open="1" @endif>
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title" id="addAddressModalLabel">{{ __('Adres Ekle') }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Kapat') }}"></button>
            </div>
            <form action="{{ route('addAddress') }}" method="post">
                @csrf
                <div class="modal-body p-4">
                    @if ($errors->address->any())
                        <div class="alert alert-danger">{{ $errors->address->first() }}</div>
                    @endif
                    <div class="row">
                        <div class="col-lg-12 mb-3">@include('partials.input', ['name' => 'address_name', 'label' => __('Adres Başlığı')])</div>
                        <div class="col-6">@include('partials.input', ['name' => 'name', 'label' => __('Ad')])</div>
                        <div class="col-6">@include('partials.input', ['name' => 'surname', 'label' => __('Soyad')])</div>
                        <div class="col-6 mt-3">@include('partials.input', ['name' => 'phone', 'type' => 'tel', 'label' => __('Telefon'), 'max' => 20])</div>
                        <div class="col-6 mt-3">@include('partials.input', ['name' => 'zip_no', 'label' => __('Posta Kodu'), 'required' => false, 'max' => 11])</div>
                        <div class="col-6 mt-3">@include('partials.input', ['name' => 'city', 'label' => __('İl')])</div>
                        <div class="col-6 mt-3">@include('partials.input', ['name' => 'district', 'label' => __('İlçe')])</div>
                        <div class="col-lg-12 mt-3">
                            <label class="w-100 font-small">{{ __('Adres') }}
                                <textarea name="address" class="form-control mt-2" maxlength="500" required>{{ old('address') }}</textarea>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn primary-button">{{ __('Kaydet') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
