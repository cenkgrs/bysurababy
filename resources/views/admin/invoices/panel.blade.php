{{-- Sipariş sayfasındaki fatura kutusu --}}
@php($invoice = $booking->invoice)
@php($ready = \App\Services\Invoices\InvoiceService::driverKey())
@php($open = in_array($booking->status, \App\Models\Bookings::INVOICEABLE))
@php($url = route('admin.invoices.operate', $booking->request_id))
@if ($invoice || $open || $booking->invoices->isNotEmpty())
<x-panel title="Fatura">
    @if ($invoice)<x-slot:actions><span class="badge badge-{{ \App\Models\Invoices::STATES[$invoice->state][1] }}">{{ \App\Models\Invoices::STATES[$invoice->state][0] }}</span></x-slot:actions>
    @endif

    @if ($invoice && $invoice->state !== 'failed')
        <p>
            <b>{{ $invoice->kind_text }}</b> {{ $invoice->number }}
            @if ($invoice->is_demo)<span class="badge badge-warning">Deneme, geçersiz</span>@endif
            <br><small class="text-muted">{{ $invoice->issued_at?->format('d.m.Y H:i') }}{{ $invoice->kind !== 'external' ? ' · '.money($invoice->total).' ₺' : '' }}{{ $invoice->vat > 0 ? ' (KDV '.money($invoice->vat).' ₺)' : '' }}</small>
            @if ($invoice->market_at)<br><small class="text-muted">{{ $booking->marketplace?->name }} siparişine eklendi</small>@endif
        </p>
    @endif
    @if ($invoice?->problem)<p class="alert alert-warning">{{ $invoice->problem }}</p>@endif

    @if ($invoice)
        <div class="invoice-actions">
            @if ($invoice->viewable)<a class="btn btn-sm btn-primary" href="{{ route('admin.invoices.document', $invoice->id) }}" target="_blank" rel="noopener">Faturayı Aç</a>@endif
            @if ($invoice->next_at)
                <form method="post" action="{{ $url }}">@csrf<button class="btn btn-sm btn-light" name="operation" value="refresh">Durumu Sor</button></form>
            @endif
            @if ($invoice->cancellable)
                <form method="post" action="{{ $url }}" data-confirm="{{ $invoice->number }} numaralı fatura iptal edilsin mi? Bu işlem geri alınamaz.{{ $invoice->to_company ? ' Alıcının onayını aldığınızdan emin olun.' : '' }}">@csrf<button class="btn btn-sm btn-outline-danger" name="operation" value="cancel">Faturayı İptal Et</button></form>
            @endif
            @if ($invoice->removable && $invoice->state !== 'failed')
                <form method="post" action="{{ $url }}" data-confirm="Fatura kaydı siparişten kaldırılsın mı?{{ $invoice->is_demo ? '' : ' Kestiğiniz fatura bundan etkilenmez.' }}">@csrf<button class="btn btn-sm btn-light" name="operation" value="remove">Kaldır</button></form>
            @endif
        </div>
    @endif

    @if ($open && (! $invoice || $invoice->state === 'failed'))
        @if ($ready)
            @php($known = $booking->marketplace_id ? $booking->cargo?->carrier_label : $booking->cargo?->cargo_date)
            <form class="invoice-issue" method="post" action="{{ $url }}">
                @csrf
                @unless ($known)
                    <select class="form-control mb-2" name="carrier_id" aria-label="Siparişi taşıyacak firma">
                        <option value="">Hangi kargoyla gidecek?</option>
                        @foreach ($carriers as $carrier)
                            <option value="{{ $carrier->id }}">{{ $carrier->name }}</option>
                        @endforeach
                        <option value="none">Kendim teslim ediyorum</option>
                    </select>
                @endunless
                <button class="btn btn-sm btn-primary" name="operation" value="issue" data-confirm="{{ money($booking->grand_total - $booking->refunded_total) }} ₺ tutarında {{ $ready === 'deneme' ? 'deneme faturası' : 'resmi fatura' }} kesilsin mi?">{{ $invoice ? 'Yeniden Dene' : 'Fatura Kes' }}</button>
                <button class="btn btn-sm btn-light" name="operation" value="preview" formtarget="_blank">Önizle</button>
            </form>
        @else
            <p class="text-muted">Siparişten e-Arşiv ve e-Fatura kesmek için <a href="{{ route('admin.settings', 'fatura') }}">entegratör bilgilerini girin</a> veya kestiğiniz faturayı yükleyin.</p>
        @endif

        <details class="mt-2" @if (! $ready || $errors->has('file') || $errors->has('number')) open @endif>
            <summary>Başka yerde kesilen faturayı yükle</summary>
            <form method="post" action="{{ $url }}" enctype="multipart/form-data">
                @csrf
                <input class="form-control mb-2 mt-2" type="file" name="file" accept="application/pdf" aria-label="Fatura PDF dosyası" required>
                <input class="form-control mb-2" name="number" placeholder="Fatura no (isteğe bağlı)" aria-label="Fatura no" maxlength="20">
                <button class="btn btn-sm btn-light" name="operation" value="upload">Yükle</button>
                <button class="btn btn-sm btn-link" name="operation" value="external" formnovalidate>Dosyasız, kesildi say</button>
            </form>
        </details>

        @php($b = $booking->billing)
        <details class="mt-2" @if ($errors->hasAny(['firm_name', 'tax_authority', 'tax_no', 'name', 'surname', 'address', 'district', 'city'])) open @endif>
            <summary>Fatura bilgilerini düzelt</summary>
            <form class="billing-edit mt-2" method="post" action="{{ $url }}">
                @csrf
                <x-field name="type" label="Alıcı" :value="$b?->type === 'company' ? 'company' : 'individual'" :options="['individual' => 'Bireysel', 'company' => 'Şirket']" />
                @foreach (['firm_name' => 'Firma adı', 'tax_authority' => 'Vergi dairesi', 'tax_no' => 'Vergi / T.C. kimlik no', 'name' => 'Ad', 'surname' => 'Soyad', 'address' => 'Adres', 'district' => 'İlçe', 'city' => 'İl', 'zip_no' => 'Posta kodu'] as $field => $label)
                    <x-field :name="$field" :label="$label" :value="$b?->$field" />
                @endforeach
                <button class="btn btn-sm btn-primary" name="operation" value="billing">Kaydet</button>
            </form>
        </details>
    @endif

    @foreach ($booking->invoices->where('state', 'cancelled') as $old)
        <p class="mt-2 mb-0"><small class="text-muted">İptal edildi: {{ $old->number }}, {{ $old->cancelled_at?->format('d.m.Y') }} @if ($old->viewable)<a href="{{ route('admin.invoices.document', $old->id) }}" target="_blank" rel="noopener">Aç</a>@endif</small></p>
    @endforeach
</x-panel>
@endif
