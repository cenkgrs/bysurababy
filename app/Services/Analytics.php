<?php

namespace App\Services;

use App\Models\Bookings;
use App\Support\Installer;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Çerez kullanmayan mağaza istatistikleri. Ziyaretçi, IP ve tarayıcıdan üretilen ve her gün değişen
 * bir özetle sayılır; IP adresi saklanmaz ve kişi günler arasında izlenemez.
 */
class Analytics
{
    public function track(Request $request, string $type, ?int $productId = null): void
    {
        $agent = (string) $request->userAgent();

        if (! Installer::installed() || $agent === '' || preg_match('/bot|crawl|spider|slurp|preview|monitor|curl|wget|python/i', $agent)) {
            return;
        }

        try {
            DB::table('analytics_events')->insert([
                'day' => now()->toDateString(),
                'type' => $type,
                'visitor' => substr(hash_hmac('sha256', now()->toDateString().$request->ip().$agent, config('app.key')), 0, 32),
                'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 191),
                'product_id' => $productId,
                'source' => $this->source($request),
                'device' => preg_match('/mobile|android|iphone|ipad/i', $agent) ? 'mobile' : 'desktop',
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function source(Request $request): ?string
    {
        if ($utm = $request->query('utm_source')) {
            return is_string($utm) ? mb_substr(mb_strtolower($utm), 0, 100) : null;
        }

        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);

        return $host && $host !== $request->getHost() ? mb_substr(preg_replace('/^www\./', '', $host), 0, 100) : null;
    }

    public function report(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $orders = fn () => Bookings::sold()->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()]);
        $events = fn () => DB::table('analytics_events')->whereBetween('day', [$from->toDateString(), $to->toDateString()]);

        $daily = $orders()->selectRaw('DATE(created_at) as d, COUNT(*) as c, SUM(grand_total) as t')->groupBy('d')->get()->keyBy('d');
        $visits = $events()->where('type', 'view')->selectRaw('day, COUNT(DISTINCT visitor) as v')->groupBy('day')->get()
            ->mapWithKeys(fn ($r) => [substr($r->day, 0, 10) => $r->v]);

        $days = [];
        for ($d = $from; $d <= $to; $d = $d->addDay()) {
            $key = $d->toDateString();
            $days[] = ['day' => $key, 'orders' => (int) ($daily[$key]->c ?? 0), 'total' => round((float) ($daily[$key]->t ?? 0), 2), 'visitors' => (int) ($visits[$key] ?? 0)];
        }

        // Ziyaretçi özeti her gün değiştiği için toplam, günlük tekil ziyaretçilerin toplamıdır.
        $unique = fn (string $type) => (int) $events()->where('type', $type)->selectRaw('COUNT(DISTINCT visitor) as c')->value('c');
        $visitors = array_sum(array_column($days, 'visitors'));
        $count = $orders()->count();
        $total = (float) $orders()->sum('grand_total');
        $refunded = (float) $orders()->sum('refunded_total');
        $earning = (float) DB::table('booking_items')->join('bookings', 'bookings.request_id', '=', 'booking_items.request_id')
            ->whereIn('bookings.id', $orders()->select('id'))
            ->selectRaw('SUM(booking_items.total_earning * (booking_items.quantity - booking_items.refunded_quantity) / booking_items.quantity) as e')->value('e');

        $items = fn () => DB::table('booking_items')->join('bookings', 'bookings.request_id', '=', 'booking_items.request_id')->whereIn('bookings.id', $orders()->select('id'));

        return [
            'days' => $days,
            'orders' => $count,
            'total' => $total,
            'net' => $total - $refunded,
            'refunded' => $refunded,
            'earning' => $earning,
            'average' => $count ? $total / $count : 0,
            'visitors' => $visitors,
            'conversion' => $visitors ? $count / $visitors * 100 : 0,
            'cancelled' => Bookings::where('status', Bookings::CANCELLED)->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])->count(),
            'funnel' => [
                'Siteyi ziyaret etti' => $visitors,
                'Ürün inceledi' => $unique('product'),
                'Sepete ekledi' => $unique('cart'),
                'Ödeme sayfasına geçti' => $unique('checkout'),
                'Sipariş verdi' => $count,
            ],
            'top_sold' => $items()->selectRaw('booking_items.product_name as name, SUM(booking_items.quantity) as value')->groupBy('booking_items.product_name')->orderByDesc('value')->limit(8)->get(),
            'top_viewed' => $events()->where('analytics_events.type', 'product')->join('products', 'products.id', '=', 'analytics_events.product_id')
                ->selectRaw('products.name as name, COUNT(*) as value')->groupBy('products.name')->orderByDesc('value')->limit(8)->get(),
            'sources' => $events()->where('type', 'view')->whereNotNull('source')->selectRaw('source as name, COUNT(DISTINCT visitor) as value')->groupBy('source')->orderByDesc('value')->limit(8)->get(),
            'devices' => $events()->where('type', 'view')->selectRaw('device as name, COUNT(DISTINCT visitor) as value')->groupBy('device')->pluck('value', 'name'),
            'methods' => $orders()->selectRaw('payment_method as name, COUNT(*) as value')->groupBy('payment_method')->pluck('value', 'name'),
        ];
    }

    public function prune(): void
    {
        DB::table('analytics_events')->where('day', '<', now()->subDays(400)->toDateString())->delete();
    }
}
