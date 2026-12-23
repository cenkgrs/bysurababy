@extends('user.layout')

@section('account')
    <div class="form-panel mt-0">
        <div class="row">
            <div class="col-6">
                <h6>{{ __('Adres Bilgilerim') }}</h6>
            </div>
            <div class="col-6 text-end">
                <button type="button" class="btn link-button p-0" data-bs-toggle="modal" data-bs-target="#addAddressModal">
                    <i class="mdi mdi-plus color-primary"></i>
                    {{ __('Yeni Adres Ekle') }}
                </button>
            </div>
        </div>
    </div>

    @include('user.addresses.partials.add')

    @include('user.addresses.partials.list')
@endsection
