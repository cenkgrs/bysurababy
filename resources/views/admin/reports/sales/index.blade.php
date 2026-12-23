@extends('admin.index', ['title' => 'Siparişler'])

@section('page-actions')
    <a class="btn btn-light" href="{{ route('admin.reports.export', request()->query()) }}"><i class="mdi mdi-download" aria-hidden="true"></i> Excel (CSV)</a>
@endsection

@section('content')
    <x-panel table>
        <nav class="tabs" aria-label="Sipariş durumu">
            @foreach (['' => 'Tümü'] + \App\Models\Bookings::SHORT_STATUSES as $key => $label)
                <a href="{{ route('admin.reports.sales', ['status' => $key === '' ? null : $key] + request()->except('status', 'page')) }}" class="{{ (string) request('status') === (string) $key ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <form method="get" class="filters">
            @if (request('status') !== null)<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <input type="search" class="form-control wide" name="q" value="{{ request('q') }}" placeholder="Sipariş no, müşteri, telefon" aria-label="Sipariş no, müşteri, telefon">
            <select class="form-control" name="method" aria-label="Ödeme veya kanal">
                <option value="">Bütün ödemeler ve kanallar</option>
                @foreach ($marketplaces as $marketplace)
                    <option value="m-{{ $marketplace->id }}" @selected(request('method') === "m-$marketplace->id")>{{ $marketplace->name }}</option>
                @endforeach
                @foreach (array_diff(array_keys(\App\Services\Payments\PaymentManager::GATEWAYS), ['marketplace']) as $method)
                    <option value="{{ $method }}" @selected(request('method') === $method)>{{ \App\Services\Payments\PaymentManager::label($method) }}</option>
                @endforeach
            </select>
            <input type="date" class="form-control" name="from" value="{{ request('from') }}" aria-label="Başlangıç tarihi">
            <input type="date" class="form-control" name="to" value="{{ request('to') }}" aria-label="Bitiş tarihi">
            <button class="btn btn-light">Filtrele</button>
        </form>
        @include('admin.reports.sales.table')
        {{ $sales->links() }}
    </x-panel>
@endsection
