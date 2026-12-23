@extends('admin.index', ['title' => $marketplace->name, 'back' => ['Pazaryerleri', route('admin.marketplaces')]])

@section('content')
    <x-panel table>@include('admin.marketplaces.tabs')</x-panel>
    @if ($marketplace->error)<div class="alert alert-warning">{{ $marketplace->error }}</div>@endif
    <form method="post" action="{{ route('admin.marketplaces.save', $marketplace->driver) }}">
        @csrf
        <div class="cols-2-1">
            <x-panel title="Bağlantı bilgileri">
                <p class="text-muted mb-3">{{ $definition['help'] }}</p>
                @if ($definition['fields'])
                    <div class="row">
                        @foreach ($definition['fields'] as $field => [$label, $secret])
                            @php($saved = $marketplace->secrets[$field] ?? '')
                            <div class="col-md-6"><x-field :name="'credentials['.$field.']'" :label="$label" :type="$secret ? 'password' : 'text'" :value="$saved" :keep="false" maxlength="250" :autocomplete="$secret ? 'new-password' : 'off'" :placeholder="$secret && $saved !== '' ? 'Kayıtlı, değiştirmek için yazın' : ''" /></div>
                        @endforeach
                    </div>
                @endif
                <label class="check"><input type="checkbox" name="active" value="1" @checked($marketplace->active || ! $marketplace->exists)> Eşitleme açık</label>
                <small class="form-text text-muted">Kaydedince bağlantı denenir. Eşitlemeyi kapatmak ürünleri pazaryerinden kaldırmaz; satışı durdurmak için önce Ürünler sekmesinden kapatın.</small>
            </x-panel>
            <x-panel title="Gönderim ayarları">
                @foreach ($definition['options'] as $key => [$label, $help])
                    <x-field :name="'options['.$key.']'" :label="$label" :value="old('options.'.$key, $marketplace->option($key))" :keep="false" :help="$help" />
                @endforeach
            </x-panel>
        </div>
        <div class="save-bar"><button class="btn btn-primary">Kaydet ve Dene</button></div>
    </form>
    @if ($marketplace->active)
        <x-panel title="Yeniden gönder">
            <form method="post" action="{{ route('admin.marketplaces.action', [$marketplace->driver, 'yeniden']) }}">
                @csrf
                <p class="text-muted mb-2">Pazaryerinin kendi panelinde elle yapılan stok ve fiyat değişikliklerini mağazadaki değerlerle düzeltir. Her gece kendiliğinden de yapılır.</p>
                <button class="btn btn-light">Bütün stok ve fiyatları yeniden gönder</button>
            </form>
        </x-panel>
    @endif
@endsection
