@extends('admin.index', ['title' => 'İadeler'])

@section('content')
    @if ($refunds->isNotEmpty())
        <x-panel title="Bekleyen para iadeleri" icon="mdi-cash-refund">
            @foreach ($refunds as $refund)
                <a href="{{ route('admin.reports.sale', $refund->request_id) }}">Siparişi aç</a>
                @include('admin.returns.refund')
            @endforeach
        </x-panel>
    @endif

    <x-panel title="İade talepleri" icon="mdi-keyboard-return">
        @forelse ($returns as $return)
            <article class="return">
                <div class="row">
                    <div class="col-lg-5">
                        <b><a href="{{ route('admin.reports.sale', $return->request_id) }}">{{ $return->booking->order_no }}</a></b>
                        <span class="badge badge-{{ ['waiting' => 'warning', 'approved' => 'info', 'completed' => 'success', 'rejected' => 'secondary'][$return->status] }}">{{ $return->status_text }}</span>
                        <br><small class="text-muted">{{ $return->created_at->format('d.m.Y H:i') }} · {{ $return->booking->contact?->name }} {{ $return->booking->contact?->surname }}, {{ $return->booking->contact?->phone }}</small>
                        <ul class="mt-2 mb-2">
                            @foreach ($return->items as $row)
                                <li>{{ $row->quantity }} x {{ $row->item?->name }} <small class="text-muted">{{ $row->item?->variant }}</small></li>
                            @endforeach
                        </ul>
                        <b>Neden:</b> {{ $return->reason }}
                        @if ($return->description)<br>{{ $return->description }}@endif
                        @if ($return->admin_note)<br><b>Notunuz:</b> {{ $return->admin_note }}@endif
                    </div>
                    @if ($return->isOpen())
                        <div class="col-lg-7">
                            <form method="post" action="{{ route('admin.returns.operate', $return->id) }}">
                                @csrf
                                <textarea class="form-control mb-2" name="admin_note" rows="2" placeholder="Müşteriye not (reddederken zorunlu)" aria-label="Müşteriye not">{{ $return->admin_note }}</textarea>
                                @if ($return->status === 'waiting')
                                    <button class="btn btn-primary btn-sm" name="operation" value="approve">Onayla, Ürünü Bekle</button>
                                @endif
                                <button class="btn btn-outline-danger btn-sm" name="operation" value="reject" data-confirm="Talep reddedilsin mi?">Reddet</button>
                            </form>
                            <form class="mt-3" method="post" action="{{ route('admin.returns.operate', $return->id) }}" data-confirm="Ürün elinize ulaştı ve kontrol edildi mi? Para iadesi başlatılır.">
                                @csrf
                                <label class="mr-3"><input type="checkbox" name="restock" value="1" checked> Stoğa geri ekle</label>
                                @if ($return->booking->cargo_price + $return->booking->payment_fee > 0)
                                    <label class="mr-3"><input type="checkbox" name="refund_cargo" value="1"> Kargo ve hizmet bedelini de iade et ({{ money($return->booking->cargo_price + $return->booking->payment_fee) }} ₺)</label>
                                @endif
                                <br><button class="btn btn-success btn-sm" name="operation" value="complete">Ürün Geldi, Parayı İade Et</button>
                            </form>
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <p class="mb-0">İade talebi yok.</p>
        @endforelse
        {{ $returns->links() }}
    </x-panel>
@endsection
