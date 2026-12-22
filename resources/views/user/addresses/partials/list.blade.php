<div class="row">
    @foreach($addresses as $address)
        <div class="col-lg-6">
            <div class="panel-custom">
                <div class="panel-custom-header">
                    <h6>{{ $address->address_name }}</h6>
                </div>

                <div class="panel-custom-body">
                    <small class="d-block font-weight-500">{{ $address->name }} {{ $address->surname }}</small>
                    <small class="d-block mt-2">{{ $address->address }}</small>
                    <small class="d-block mt-2">{{ $address->city }} / {{ $address->district }}</small>
                    <small class="d-block mt-2">{{ $address->phone }}</small>

                    <form method="post" action="{{ route('deleteAddress', $address->id) }}" data-confirm="{{ __('Adres silinsin mi?') }}">
                        @csrf
                        <button class="btn link-button mt-3 p-0"><i class="mdi mdi-trash-can-outline color-primary mr-5"></i>{{ __('Sil') }}</button>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>
