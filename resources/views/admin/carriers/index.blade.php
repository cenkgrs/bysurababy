@extends('admin.index', ['title' => 'Kargo Firmaları'])

@section('content')
    <p class="text-muted mb-3">Firmadan aldığınız web servis bilgilerini girince kargo hareketleri siparişlerde kendiliğinden görünür. Bilgisi girilmeyen firmada müşteri yalnızca takip bağlantısını görür.</p>
    <x-panel title="Kargo Firmaları" icon="mdi-truck-outline">
        @foreach ($carriers->concat([null]) as $carrier)
            @php($mine = old('id') == $carrier?->id && old('name') !== null)
            <details class="carrier" @if ($mine || session('carrier') === $carrier?->id && $carrier) open @endif>
                <summary>
                    {{ $carrier?->name ?? 'Yeni firma ekle' }}
                    @if ($carrier)
                        <span class="badge {{ $carrier->connected ? 'badge-success' : 'badge-secondary' }}">{{ ! $carrier->status ? 'Kapalı' : ($carrier->connected ? 'Takip bağlı' : ($carrier->driver ? 'Bilgi girilmedi' : 'Yalnızca bağlantı')) }}</span>
                    @endif
                </summary>
                <form method="post" action="{{ route('admin.carriers.save') }}">
                    @csrf
                    @if ($carrier)<input type="hidden" name="id" value="{{ $carrier->id }}">@endif
                    <div class="row g-3">
                        <label class="col-md-4">Firma adı
                            <input class="form-control" name="name" value="{{ $mine ? old('name') : $carrier?->name }}" maxlength="100" required>
                        </label>
                        <label class="col-md-8">Takip sayfası adresi (numaranın yerine {no} yazın)
                            <input class="form-control" name="tracking_url" value="{{ $mine ? old('tracking_url') : $carrier?->tracking_url }}" placeholder="https://.../?no={no}">
                        </label>
                        <label class="col-md-4">Takip servisi
                            <select class="form-control" name="driver">
                                <option value="">Yok, yalnızca bağlantı</option>
                                @foreach ($drivers as $key => $driver)
                                    <option value="{{ $key }}" @selected(($mine ? old('driver') : $carrier?->driver) === $key)>{{ $driver['label'] }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    @foreach ($drivers as $key => $driver)
                        <fieldset data-driver="{{ $key }}" @if ($carrier?->driver !== $key) hidden disabled @endif>
                            <p class="text-muted">{{ $driver['help'] }}</p>
                            <div class="row g-3 mt-0">
                                @foreach ($driver['fields'] as $field => [$label, $secret])
                                    @php($saved = $carrier?->driver === $key ? ($carrier->secrets[$field] ?? '') : '')
                                    <label class="col-md-4">{{ $label }}
                                        <input class="form-control" type="{{ $secret ? 'password' : 'text' }}" name="credentials[{{ $field }}]" value="{{ $secret ? '' : $saved }}" maxlength="250" autocomplete="{{ $secret ? 'new-password' : 'off' }}" @if ($secret && $saved !== '') placeholder="Kayıtlı, değiştirmek için yazın" @endif>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                    <div class="carrier-save">
                        <button class="btn btn-primary">{{ $carrier ? 'Kaydet' : 'Ekle' }}</button>
                        <label class="mb-0"><input type="checkbox" name="status" value="1" @checked($carrier?->status ?? true)> Aktif</label>
                    </div>
                </form>
                @if ($carrier?->connected)
                    <form class="carrier-test" method="post" action="{{ route('admin.carriers.test', $carrier->id) }}">
                        @csrf
                        <input class="form-control" name="tracking_no" placeholder="Bilinen bir takip no" aria-label="Takip no" maxlength="100" required>
                        <button class="btn btn-outline-primary">Kayıtlı bilgileri sına</button>
                    </form>
                @endif
            </details>
        @endforeach
    </x-panel>
@endsection
