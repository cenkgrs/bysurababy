<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bookings;
use App\Models\Carriers;
use App\Models\Marketplaces;
use App\Models\Refunds;
use App\Services\Cargo\CargoTracker;
use App\Services\Invoices\InvoiceService;
use App\Services\Marketplaces\MarketplaceSync;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ReportsController extends Controller
{
    public function __construct(private OrderService $orders) {}

    private function query(Request $request)
    {
        $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);

        return Bookings::with('booking_items', 'contact', 'user', 'cargo.carrier', 'marketplace', 'invoices')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->integer('status')), fn ($q) => $q->real())
            ->when($request->filled('method'), fn ($q) => str_starts_with(request_text('method'), 'm-') ? $q->where('marketplace_id', (int) substr(request_text('method'), 2)) : $q->where('payment_method', $request->input('method')))
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', $request->input('from').' 00:00:00'))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', $request->input('to').' 23:59:59'))
            ->when($request->filled('q'), function ($q) {
                $like = '%'.addcslashes(request_text('q'), '%_\\').'%';
                $q->where(fn ($q) => $q->where('order_no', 'like', $like)->orWhere('marketplace_order', 'like', $like)->orWhereHas('contact', fn ($c) => $c
                    ->where('name', 'like', $like)->orWhere('surname', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)));
            })->latest('id');
    }

    public function sales(Request $request)
    {
        rescue(fn () => $this->orders->expireStale(5));
        defer(fn () => app(CargoTracker::class)->refreshDue(5));
        defer(fn () => app(MarketplaceSync::class)->refreshDue());

        return view('admin.reports.sales.index', ['sales' => $this->query($request)->paginate(30)->withQueryString(), 'marketplaces' => Marketplaces::get()]);
    }

    /** Muhasebe için filtrelenmiş liste. */
    public function export(Request $request)
    {
        $query = $this->query($request)->with('billing');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel'in Türkçe karakterleri doğru açması için
            fputcsv($out, ['Sipariş No', 'Tarih', 'Durum', 'Ad Soyad', 'E-posta', 'Telefon', 'Firma', 'Vergi No', 'Ödeme', 'Ürün Toplamı', 'Kargo', 'Hizmet Bedeli', 'Genel Toplam', 'İade', 'Fatura No'], ';', escape: '');

            foreach ($query->lazy(200) as $b) {
                $row = [$b->order_no, $b->created_at->format('d.m.Y H:i'), $b->status_text, $b->contact?->name.' '.$b->contact?->surname, $b->contact?->email, $b->contact?->phone,
                    $b->billing?->firm_name, $b->billing?->tax_no, $b->channel,
                    money($b->total_price), money($b->cargo_price), money($b->payment_fee), money($b->grand_total), money($b->refunded_total), $b->invoice?->number];
                // Müşterinin yazdığı metin Excel'de formül olarak çalışmasın.
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, $row), ';', escape: '');
            }
            fclose($out);
        }, 'siparisler-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function sale(string $request_id)
    {
        defer(fn () => app(InvoiceService::class)->refreshDue());

        return view('admin.reports.sale.index', [
            'booking' => Bookings::with('booking_items.product', 'billing', 'contact', 'user', 'cargo.carrier', 'payments', 'refunds', 'returns.items.item', 'events', 'invoices')->where('request_id', $request_id)->firstOrFail(),
            'carriers' => Carriers::where('status', 1)->orderBy('name')->get(),
        ]);
    }

    public function operate(Request $request, string $request_id)
    {
        $booking = Bookings::where('request_id', $request_id)->firstOrFail();
        $actor = Auth::guard('admin')->user()->name;

        if ($booking->marketplace_id) {
            return $this->operateMarketplace($request, $booking, $actor);
        }

        switch ($request->input('operation')) {
            case 'paid':
                $this->orders->confirmBankTransfer($booking, $actor);
                break;
            case 'prepare':
                $this->orders->prepare($booking, $actor);
                break;
            case 'ship':
                $input = $request->validate([
                    'carrier_id' => $request->input('carrier_id') === 'none' ? 'required' : ['required', Rule::exists('carriers', 'id')],
                    'tracking_no' => 'nullable|string|max:100',
                ], ['carrier_id.required' => 'Kargo firmasını seçin.']);
                $this->orders->ship($booking, $input['carrier_id'] === 'none' ? null : (int) $input['carrier_id'], $input['tracking_no'] ?? null, $actor);
                break;
            case 'cargo':
                $changed = app(CargoTracker::class)->refresh($booking, true);
                if ($error = $booking->cargo?->refresh()->error) {
                    return back()->with('error_message', $error);
                }

                return back()->with('success_message', $changed ? 'Kargo durumu güncellendi' : 'Kargo firmasında yeni hareket yok');
            case 'deliver':
                $this->orders->deliver($booking, $actor);
                break;
            case 'cancel':
                $this->orders->cancel($booking, $actor);
                break;
            default:
                abort(422);
        }

        return back()->with('success_message', 'Sipariş güncellendi');
    }

    /** Kargo ve teslim bilgisi pazaryerinden gelir; panelden hazırlama ve iptal bildirilir. */
    private function operateMarketplace(Request $request, Bookings $booking, string $actor)
    {
        $sync = app(MarketplaceSync::class);
        match ($request->input('operation')) {
            'prepare' => $sync->prepare($booking, $actor),
            'cancel' => $sync->cancel($booking, request_text('reason'), $actor),
            default => abort(422),
        };

        return back()->with('success_message', $booking->marketplace->name.' siparişi güncellendi');
    }

    public function refund(Request $request, int $id)
    {
        $refund = Refunds::findOrFail($id);

        if ($request->input('operation') === 'done') {
            $this->orders->markRefunded($refund, Auth::guard('admin')->user()->name);

            return back()->with('success_message', 'İade tamamlandı olarak işaretlendi');
        }

        $refund = $this->orders->runRefund($refund);

        return back()->with($refund->status === 'done' ? 'success_message' : 'error_message', $refund->status === 'done' ? 'İade gönderildi' : 'İade gönderilemedi: '.$refund->note);
    }
}
