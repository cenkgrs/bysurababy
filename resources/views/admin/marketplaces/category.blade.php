@extends('admin.index', ['title' => $sub?->name ?? $category->name, 'back' => [$marketplace->name.' kategorileri', route('admin.marketplaces.categories', $marketplace->driver)]])
@php($sources = \App\Services\Marketplaces\ListingBuilder::SOURCES)
@php($action = route('admin.marketplaces.category.save', [$marketplace->driver, $category->id, $sub?->id ?? 0]))

@section('content')
    <x-panel :title="$marketplace->name.' kategorisi'">
        @if ($mapping)
            <div class="chosen">
                <b>{{ $mapping->remote_name }}</b>
                <form method="post" action="{{ $action }}" data-confirm="Eşleme kaldırılsın mı?">@csrf<button class="btn btn-sm btn-outline-danger" name="operation" value="delete">Kaldır</button></form>
            </div>
        @endif
        <form method="get" class="inline-form">
            <input type="search" class="form-control" name="q" value="{{ $search }}" placeholder="Kategori ara, örneğin tişört" aria-label="Kategori ara">
            <button class="btn btn-light">Ara</button>
        </form>
        @if ($search !== '')
            <form method="post" action="{{ $action }}" class="choices">
                @csrf
                @forelse ($results as $id => $name)
                    <button name="remote_id" value="{{ $id }}">{{ $name }}</button>
                @empty
                    <p class="text-muted">"{{ $search }}" için kategori bulunamadı, başka bir sözcükle arayın.</p>
                @endforelse
            </form>
        @endif
    </x-panel>

    @if ($mapping)
        <form method="post" action="{{ $action }}">
            @csrf
            <x-panel title="İstenen bilgiler">
                <p class="text-muted mb-3">Kutuya yazınca {{ $marketplace->name }} listesindeki değerler çıkar. Boş bırakılan, zorunlu değilse gönderilmez.</p>
                @foreach ($attributes as $a)
                    @php($name = 'rules['.$a['id'].']')
                    <div class="attribute" data-attribute>
                        <div class="attribute-head">
                            <b>{{ $a['name'] }}</b>@if ($a['required']) <span class="badge badge-warning">Zorunlu</span>@endif
                            <select class="form-control" name="{{ $name }}[source]" aria-label="{{ $a['name'] }} kaynağı">
                                <option value="none" @selected($a['source'] === 'none')>Gönderme</option>
                                <option value="fixed" @selected($a['source'] === 'fixed')>Hepsinde aynı değer</option>
                                @foreach ($sources as $key => [$label])<option value="{{ $key }}" @selected($a['source'] === $key)>{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        @if ($a['values'])<datalist id="v-{{ $a['id'] }}">@foreach ($a['values'] as $value)<option value="{{ $value }}">@endforeach</datalist>@endif
                        <div class="attribute-values" data-source="fixed" @if ($a['source'] !== 'fixed') hidden @endif>
                            <input class="form-control" name="{{ $name }}[value]" value="{{ $a['value'] }}" list="v-{{ $a['id'] }}" placeholder="Değer" aria-label="{{ $a['name'] }}" maxlength="200">
                        </div>
                        @if ($a['map'])
                            <div class="attribute-values" data-source="{{ $a['source'] }}">
                                @foreach ($a['map'] as $row)
                                    <label @class(['missing' => ! $row['value'] && $a['required']])><span>{{ $row['label'] }}</span><input class="form-control" name="{{ $name }}[map][{{ $row['own'] }}]" value="{{ $row['value'] }}" list="v-{{ $a['id'] }}" placeholder="Karşılığını seçin" maxlength="200"></label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </x-panel>
            <div class="save-bar"><button class="btn btn-primary">Kaydet</button></div>
        </form>
    @endif
@endsection
