<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bookings;
use App\Models\Invoices;
use App\Models\Messages;
use App\Models\Products;
use App\Models\Refunds;
use App\Models\ReturnRequests;
use App\Models\Reviews;
use App\Services\Analytics;
use App\Services\Cargo\CargoTracker;
use App\Services\Invoices\InvoiceService;
use App\Services\Notifier;
use App\Services\OrderService;
use App\Services\Payments\IyzicoGateway;
use App\Services\Payments\PaymentManager;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Analytics $analytics, OrderService $orders, PaymentManager $payments)
    {
        rescue(fn () => $orders->expireStale(5));
        defer(fn () => app(CargoTracker::class)->refreshDue(5));

        $today = CarbonImmutable::today();

        return view('admin.dashboard.index', [
            'report' => $analytics->report($today->subDays(29), $today),
            'previous' => $analytics->report($today->subDays(59), $today->subDays(30)),
            'todo' => array_filter([
                ['Hazırlanacak sipariş', Bookings::where('status', Bookings::RECEIVED)->count(), route('admin.reports.sales', ['status' => Bookings::RECEIVED]), 'mdi-package-variant'],
                ['Havale bekleyen sipariş', Bookings::where('status', Bookings::AWAITING_PAYMENT)->where('payment_method', 'bank')->count(), route('admin.reports.sales', ['status' => Bookings::AWAITING_PAYMENT]), 'mdi-bank'],
                ['İade talebi', ReturnRequests::whereIn('status', ['waiting', 'approved'])->count(), route('admin.returns'), 'mdi-keyboard-return'],
                ['Yapılacak para iadesi', Refunds::whereIn('status', ['manual', 'failed', 'processing'])->count(), route('admin.returns'), 'mdi-cash-refund'],
                ['Kesilecek fatura', InvoiceService::driverKey() ? Bookings::uninvoiced()->whereIn('status', [Bookings::SHIPPED, Bookings::DELIVERED])->count() : 0, route('admin.invoices'), 'mdi-receipt'],
                ['Sorunlu fatura', Invoices::problems()->count(), route('admin.invoices', ['tab' => 'sorunlu']), 'mdi-receipt'],
                ['Onay bekleyen yorum', Reviews::where('st_waiting', 1)->count(), route('admin.reviews'), 'mdi-comment-outline'],
                ['Okunmamış mesaj', Messages::whereNull('read_at')->count(), route('admin.messages'), 'mdi-email-outline'],
                ['Stoğu biten ürün', Products::where('status', 1)->where('stock', '<=', 0)->count(), route('admin.products', ['stock' => 'out']), 'mdi-alert-outline'],
            ], fn ($row) => $row[1] > 0),
            'setup' => [
                ['Logo ve renkleri seçin', (bool) setting('logo'), route('admin.settings', 'gorunum')],
                ['Şirket ve iletişim bilgilerini girin', setting('company_title') && setting('contact_address') && setting('contact_phone'), route('admin.settings', 'genel')],
                ['Ödeme yöntemini tanımlayın', (bool) array_filter($payments->available(100), fn ($g) => ! ($g instanceof IyzicoGateway && $g->demo())), route('admin.settings', 'odeme')],
                ['E-posta hesabını bağlayın', Notifier::configured(), route('admin.settings', 'eposta')],
                ['Kendi ürünlerinizi ekleyin', Products::where('photo', 'not like', 'demo/%')->exists(), route('admin.products.addProduct')],
            ],
            'latest' => Bookings::real()->with('contact', 'booking_items', 'cargo.carrier')->latest('id')->take(6)->get(),
        ]);
    }

    public function analytics(Request $request, Analytics $analytics)
    {
        $input = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'range' => 'nullable|in:7,30,90']);
        $to = isset($input['to']) ? CarbonImmutable::parse($input['to']) : CarbonImmutable::today();
        $from = isset($input['from']) ? CarbonImmutable::parse($input['from']) : $to->subDays((int) ($input['range'] ?? 30) - 1);

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        // Günlük tablo bir yıldan uzun aralıkta okunmaz hale gelir.
        $from = $from->max($to->subYear());

        return view('admin.analytics.index', [
            'report' => $analytics->report($from, $to),
            'from' => $from,
            'to' => $to,
            'range' => isset($input['from']) ? null : (int) ($input['range'] ?? 30),
        ]);
    }
}
