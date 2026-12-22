@extends('admin.index', ['title' => 'Kargo Firmaları'])

@section('content')
    <x-panel title="Kargo Firmaları" icon="mdi-truck-outline">
        <p class="text-muted">Takip adresinde numaranın geleceği yere {no} yazın. Müşteri sipariş sayfasındaki bağlantıyla kargosunu bu adresten izler.</p>
        @foreach ($carriers->concat([null]) as $carrier)
            <form class="carrier" method="post" action="{{ route('admin.carriers.save') }}">
                @csrf
                @if ($carrier)<input type="hidden" name="id" value="{{ $carrier->id }}">@endif
                <input class="form-control" name="name" placeholder="Yeni firma adı" aria-label="Firma adı" value="{{ $carrier?->name }}" required>
                <input class="form-control" name="tracking_url" placeholder="https://.../?no={no}" aria-label="Takip adresi" value="{{ $carrier?->tracking_url }}">
                <label class="mb-0"><input type="checkbox" name="status" value="1" @checked($carrier?->status ?? true)> Aktif</label>
                <button class="btn btn-sm btn-{{ $carrier ? 'outline-primary' : 'primary' }}">{{ $carrier ? 'Kaydet' : 'Ekle' }}</button>
            </form>
        @endforeach
    </x-panel>
@endsection
