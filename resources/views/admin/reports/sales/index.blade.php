@extends('admin.index', ['title' => 'Siparişler'])

@section('content')
    <x-panel title="Filtrele">
        <form method="get" class="row align-items-end">
            <div class="col-lg-3"><x-field name="q" label="Sipariş no, müşteri, telefon" :value="request('q')" /></div>
            <div class="col-lg-2"><x-field name="status" label="Durum" :value="request('status')" :options="['' => 'Tümü'] + \App\Models\Bookings::STATUSES" /></div>
            <div class="col-lg-2"><x-field name="method" label="Ödeme" :value="request('method')" :options="['' => 'Tümü'] + collect(\App\Services\Payments\PaymentManager::GATEWAYS)->map(fn ($c, $k) => \App\Services\Payments\PaymentManager::label($k))->all()" /></div>
            <div class="col-lg-2"><x-field name="from" label="Başlangıç" type="date" :value="request('from')" /></div>
            <div class="col-lg-2"><x-field name="to" label="Bitiş" type="date" :value="request('to')" /></div>
            <div class="col-lg-1"><div class="form-group"><button class="btn btn-primary">Uygula</button></div></div>
        </form>
    </x-panel>

    <x-panel title="Siparişler" icon="mdi-cart-outline" table>
        <x-slot:actions><a href="{{ route('admin.reports.export', request()->query()) }}"><i class="mdi mdi-download"></i> Excel (CSV)</a></x-slot:actions>
        @include('admin.reports.sales.table')
        <div class="p-3">{{ $sales->links() }}</div>
    </x-panel>
@endsection
