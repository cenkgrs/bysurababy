<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bookings;
use App\Models\Invoices;
use App\Services\Invoices\InvoiceException;
use App\Services\Invoices\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvoiceController extends Controller
{
    /** Toplu kesimde her fatura entegratöre ayrı gider; istek zaman aşımına uğramasın. */
    private const BULK = 20;

    public function __construct(private InvoiceService $invoices) {}

    public function index(Request $request)
    {
        defer(fn () => $this->invoices->refreshDue());

        $tab = in_array($request->input('tab'), ['kesilen', 'sorunlu', 'iptal']) ? $request->input('tab') : 'kesilecek';
        $like = '%'.addcslashes(request_text('q'), '%_\\').'%';
        $orders = fn ($q) => $q->where(fn ($q) => $q->where('order_no', 'like', $like)->orWhere('marketplace_order', 'like', $like)
            ->orWhereHas('contact', fn ($c) => $c->where('name', 'like', $like)->orWhere('surname', 'like', $like)));
        $problems = Invoices::problems();

        if ($tab === 'kesilecek') {
            $rows = Bookings::uninvoiced()->with('contact', 'billing', 'marketplace', 'cargo')->when($request->filled('q'), $orders)->oldest('id');
        } else {
            $rows = match ($tab) {
                'kesilen' => Invoices::whereIn('state', ['sending', 'waiting', 'issued']),
                'iptal' => Invoices::where('state', 'cancelled'),
                default => clone $problems,
            };
            $rows->with('booking.contact', 'booking.marketplace')->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('number', 'like', $like)->orWhereHas('booking', $orders)))->latest('id');
        }

        return view('admin.invoices.index', [
            'tab' => $tab, 'rows' => $rows->paginate(30)->withQueryString(), 'ready' => InvoiceService::driverKey() !== null,
            'counts' => ['kesilecek' => Bookings::uninvoiced()->count(), 'sorunlu' => $problems->count()],
        ]);
    }

    public function bulk(Request $request)
    {
        $input = $request->validate(['orders' => 'required|array|max:'.($request->input('operation') === 'external' ? 100 : self::BULK), 'orders.*' => 'integer', 'operation' => 'required|in:issue,external'],
            ['orders.required' => 'Önce sipariş seçin.', 'orders.max' => 'Bir seferde en çok :max sipariş seçin.']);
        $actor = Auth::guard('admin')->user()->name;
        $done = 0;
        $errors = [];

        @set_time_limit(300);
        foreach (Bookings::uninvoiced()->whereIn('id', $input['orders'])->oldest('id')->get() as $booking) {
            try {
                $input['operation'] === 'issue' ? $this->invoices->issue($booking) : $this->invoices->attach($booking, null, null, $actor);
                $done++;
            } catch (InvoiceException $e) {
                $errors[] = "$booking->order_no: ".$e->getMessage();
            }
        }

        $text = $input['operation'] === 'issue' ? "$done fatura kesildi" : "$done sipariş listeden çıkarıldı";

        return back()->with($errors ? 'error_message' : 'success_message', $errors ? $text.', '.count($errors).' siparişte sorun var. '.implode(' ', array_slice($errors, 0, 3)) : $text);
    }

    public function document(int $id)
    {
        return Invoices::with('booking')->findOrFail($id)->response();
    }

    public function operate(Request $request, string $request_id)
    {
        $booking = $this->booking($request_id);
        $actor = Auth::guard('admin')->user()->name;
        $invoice = $booking->invoice;
        $operation = $request->input('operation');

        if ($operation === 'preview') {
            $data = $this->invoices->draft($booking, request_text('carrier_id') ?: null);

            return view('invoices.document', ['data' => $data, 'kind' => $data['kind'], 'number' => null, 'uuid' => null, 'stamp' => 'ÖNİZLEME']);
        }
        if ($operation === 'issue') {
            $invoice = $this->invoices->issue($booking, request_text('carrier_id') ?: null);

            return $invoice->state === 'failed' ? back()->with('error_message', $invoice->error)
                : back()->with('success_message', $invoice->state === 'issued' ? "$invoice->kind_text kesildi: $invoice->number" : 'Fatura gönderildi, sonucu birazdan burada görünür');
        }
        if ($operation === 'upload') {
            $input = $request->validate(['file' => 'required|file|mimes:pdf|max:10240', 'number' => 'nullable|string|max:20|regex:/^[A-Za-z0-9\-]+$/'], [], ['file' => 'fatura dosyası', 'number' => 'fatura no']);
            $this->invoices->attach($booking, $input['file'], $input['number'] ?? null, $actor);

            return back()->with('success_message', 'Fatura siparişe eklendi');
        }
        if ($operation === 'external') {
            $this->invoices->attach($booking, null, null, $actor);

            return back()->with('success_message', 'Sipariş fatura bekleyenlerden çıkarıldı');
        }
        if ($operation === 'billing') {
            return $this->billing($request, $booking, $invoice);
        }

        abort_unless($invoice !== null, 404);
        switch ($operation) {
            case 'refresh':
                $this->invoices->advance($invoice);

                return $invoice->refresh()->error || $invoice->market_error ? back()->with('error_message', $invoice->error ?: $invoice->market_error) : back()->with('success_message', 'Fatura durumu: '.Invoices::STATES[$invoice->state][0]);
            case 'cancel':
                $this->invoices->cancel($invoice, $actor);

                return back()->with('success_message', 'Fatura iptal edildi');
            case 'remove':
                $this->invoices->remove($invoice, $actor);

                return back()->with('success_message', 'Fatura kaydı kaldırıldı');
        }
        abort(422);
    }

    /** Faturası kesilmemiş siparişte alıcı bilgilerinin düzeltilmesi. */
    private function billing(Request $request, Bookings $booking, ?Invoices $invoice)
    {
        if ($invoice && $invoice->state !== 'failed') {
            throw new InvoiceException('Faturası kesilen siparişin fatura bilgileri değiştirilemez.');
        }
        $company = $request->input('type') === 'company';
        $input = $request->validate([
            'type' => 'required|in:company,individual',
            'firm_name' => $company ? 'required|string|max:150' : 'nullable', 'tax_authority' => $company ? 'required|string|max:50' : 'nullable', 'tax_no' => ['nullable', 'regex:/^\d{10,11}$/', $company ? 'required' : 'nullable'],
            'name' => $company ? 'nullable|string|max:50' : 'required|string|max:50', 'surname' => $company ? 'nullable|string|max:50' : 'required|string|max:50',
            'address' => 'required|string|max:500', 'district' => 'required|string|max:50', 'city' => 'required|string|max:50', 'zip_no' => 'nullable|string|max:11',
        ], [], ['firm_name' => 'firma adı', 'tax_authority' => 'vergi dairesi', 'tax_no' => 'vergi / T.C. kimlik no', 'name' => 'ad', 'surname' => 'soyad', 'address' => 'adres', 'district' => 'ilçe', 'city' => 'il']);

        $booking->billing()->updateOrCreate([], $input);

        return back()->with('success_message', 'Fatura bilgileri kaydedildi');
    }

    private function booking(string $request_id): Bookings
    {
        return Bookings::real()->where('request_id', $request_id)->firstOrFail();
    }
}
