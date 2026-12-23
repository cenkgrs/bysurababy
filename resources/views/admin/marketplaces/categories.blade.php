@extends('admin.index', ['title' => $marketplace->name, 'back' => ['Pazaryerleri', route('admin.marketplaces')]])

@section('page-intro', 'Her kategorinin '.$marketplace->name.' karşılığını bir kez seçin. Alt kategoride seçim yoksa üst kategorininki kullanılır.')

@section('content')
    <x-panel table>
        @include('admin.marketplaces.tabs')
        <table>
            <thead><tr><th>Mağaza kategorisi</th><th class="num">Ürün</th><th>{{ $marketplace->name }} kategorisi</th><th></th></tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    @php($own = $mappings[$row['category']->id.'-'.($row['sub']->id ?? 0)] ?? null)
                    @php($parent = $row['sub'] ? $mappings[$row['category']->id.'-0'] ?? null : null)
                    <tr>
                        <td data-label="Mağaza kategorisi">@if ($row['sub'])<span class="sub-row">{{ $row['sub']->name }}</span>@else<b>{{ $row['category']->name }}</b>@endif</td>
                        <td data-label="Ürün" class="num">{{ $row['total'] }}</td>
                        <td data-label="{{ $marketplace->name }} kategorisi" class="wrap">
                            @if ($own){{ $own->remote_name }}
                            @elseif ($parent)<span class="text-muted">Üst kategoriyle aynı</span>
                            @else<span class="badge badge-{{ $row['total'] ? 'warning' : 'secondary' }}">Seçilmedi</span>@endif
                        </td>
                        <td class="row-actions"><a href="{{ route('admin.marketplaces.category', [$marketplace->driver, $row['category']->id, $row['sub']->id ?? 0]) }}">{{ $own ? 'Düzenle' : 'Seç' }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-panel>
@endsection
