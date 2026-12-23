<?php

namespace App\Services\Cargo;

use App\Models\Bookings;
use App\Models\CargoInformations;
use App\Models\Carriers;
use App\Services\Notifier;
use App\Services\OrderService;
use Carbon\Carbon;
use DomainException;
use Throwable;

/** Kargodaki siparişlerin durumunu firmadan alır, siparişe işler. */
class CargoTracker
{
    public function __construct(private OrderService $orders, private Notifier $notifier) {}

    public static function driver(Carriers $carrier): ?CargoDriver
    {
        $definition = config("cargo.drivers.$carrier->driver");

        return $definition && $carrier->connected ? new $definition['class']($carrier->secrets) : null;
    }

    /** Bağlantı denemesi: sonucu kaydetmeden döner. */
    public function test(Carriers $carrier, string $reference): ?Tracking
    {
        $driver = self::driver($carrier) ?? throw new CargoException('Önce firma bilgilerini girip kaydedin.');

        return $driver->track([$reference], now()->subMinutes(3));
    }

    /** Süresi gelen siparişleri sorgular; zamanlanmış görev yoksa sayfa açılışlarında birkaç tanesi yenilenir. */
    public function refreshDue(int $limit): int
    {
        $drivers = Carriers::whereNotNull('driver')->get()->filter(fn (Carriers $carrier) => $carrier->connected);

        return Bookings::with('cargo.carrier')->where('status', Bookings::SHIPPED)
            ->where('cargo_date', '>', now()->subDays(config('cargo.max_days')))
            ->whereHas('cargo', fn ($q) => $q->whereIn('carrier_id', $drivers->modelKeys())->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<', now()->subMinutes(config('cargo.interval')))))
            ->orderBy(CargoInformations::select('checked_at')->whereColumn('cargo_informations.request_id', 'bookings.request_id')->limit(1))
            ->limit($limit)->get()
            ->filter(fn (Bookings $booking) => rescue(fn () => $this->refresh($booking), false))->count();
    }

    /** Durum değiştiyse true döner. Aynı kargo aralık dolmadan yeniden sorulmaz. */
    public function refresh(Bookings $booking, bool $force = false): bool
    {
        $cargo = $booking->cargo;
        $driver = $cargo?->carrier ? self::driver($cargo->carrier) : null;

        if (! $driver || $booking->status !== Bookings::SHIPPED) {
            return false;
        }

        $wait = $force || $cargo->carrier->driver === 'deneme' ? 10 : config('cargo.interval') * 60;
        $claimed = CargoInformations::whereKey($cargo->id)->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<=', now()->subSeconds($wait)))->update(['checked_at' => now()]);

        if (! $claimed) {
            return false;
        }

        try {
            $references = array_values(array_unique(array_filter([trim((string) $cargo->tracking_no), $booking->order_no])));
            $tracking = $driver->track($references, $booking->cargo_date);
        } catch (Throwable $e) {
            if (! $e instanceof CargoException) {
                report($e);
            }
            $cargo->update(['error' => mb_substr($e instanceof CargoException ? $e->getMessage() : 'Firmanın yanıtı okunamadı.', 0, 250)]);

            return false;
        }

        if (! $tracking) {
            $cargo->update(['error' => null]);

            return false;
        }

        return $this->store($booking, $cargo, $tracking, $driver->partial);
    }

    private function store(Bookings $booking, CargoInformations $cargo, Tracking $tracking, bool $partial): bool
    {
        $movements = array_map(fn (Movement $m) => $m->toArray(), $tracking->movements);
        if ($partial) {
            $movements = collect($movements)->concat($cargo->movements ?? [])->unique(fn ($m) => $m['at'].$m['text'].$m['place'])->sortByDesc('at')->values()->all();
        }

        $label = config("cargo.states.$tracking->state");
        $previous = $cargo->state;
        $before = [$cargo->state, $cargo->state_text, $cargo->movements];

        $cargo->update([
            'state' => $tracking->state,
            'state_text' => mb_substr($tracking->text ?: $label, 0, 250),
            'movements' => array_slice($movements, 0, 60),
            'carrier_url' => preg_match('#^https?://#i', (string) $tracking->url) ? mb_substr($tracking->url, 0, 500) : null,
            'error' => null,
        ]);

        if ($previous !== $tracking->state) {
            $booking->events()->create(['text' => "Kargo durumu: $label.", 'actor' => $cargo->carrier->name]);

            if (in_array($tracking->state, ['failed', 'returned', 'cancelled'])) {
                $this->notifier->cargoProblem($booking, $label, (string) $cargo->state_text);
            }
        }

        if ($tracking->state === 'delivered' && setting('cargo_auto_deliver')) {
            try {
                $this->orders->deliver($booking, $cargo->carrier->name, $this->deliveredAt($booking, $tracking->deliveredAt));
            } catch (DomainException) {
                // Sipariş bu sırada panelden güncellenmiş.
            }
        }

        return $before !== [$cargo->state, $cargo->state_text, $cargo->movements];
    }

    /** İade süresi teslimle başlar; firmanın tarihi kargoya verilişten önce veya gelecekte olamaz. */
    private function deliveredAt(Bookings $booking, ?Carbon $at): Carbon
    {
        return $at && $at->isPast() && $at->gte($booking->cargo_date->copy()->startOfDay()) ? $at->max($booking->cargo_date) : now();
    }
}
