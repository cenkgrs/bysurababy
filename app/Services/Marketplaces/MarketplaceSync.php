<?php

namespace App\Services\Marketplaces;

use App\Models\Bookings;
use App\Models\MarketplaceListings;
use App\Models\Marketplaces;
use App\Models\MarketplaceTasks;
use App\Models\Products;
use App\Models\ReturnRequests;
use App\Services\OrderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Mağaza ile pazaryerlerini eşitler. Stok, fiyat ve açık/kapalı durumunda mağaza esastır: ilana en son ne bildirildiği
 * saklanır, ürün ondan farklıysa yeniden gönderilir. Yarıda kalan eşitleme bir sonrakinde kaldığı yerden sürer.
 */
class MarketplaceSync
{
    private const CHUNK = 500;

    private float $until = 0;

    public function __construct(private OrderService $orders) {}

    /** Zamanlanmış görev ve panel sayfaları çağırır; süresi gelmeyen pazaryeri atlanır. */
    public function refreshDue(int $seconds = 40): void
    {
        $active = Marketplaces::where('active', true)->get();
        $ran = false;
        foreach ($active as $marketplace) {
            $wait = $marketplace->driver === 'deneme' ? 5 : config('marketplaces.interval') * 60 - 10;
            if (! $marketplace->synced_at || $marketplace->synced_at->lte(now()->subSeconds($wait))) {
                $ran = $this->run($marketplace, $seconds) || $ran;
            }
        }

        // Birinde satılan ürünün stoğu diğerlerine de hemen gitsin.
        if ($ran && $active->count() > 1) {
            $active->each(fn ($marketplace) => $this->run($marketplace, 20, false));
        }
    }

    /**
     * Mağazada stok, fiyat veya durum değişti: yanıt gönderildikten sonra fark pazaryerlerine iletilir.
     *
     * @param  int[]  $products  bilgisi düzeltilen ürünler; hatalı ilanları yeniden denenir
     */
    public static function changed(array $products = []): void
    {
        if (! Marketplaces::where('active', true)->exists()) {
            return;
        }
        if ($products) {
            MarketplaceListings::whereIn('product_id', $products)->where('state', 'error')->update(['state' => 'new']);
            MarketplaceListings::whereIn('product_id', $products)->update(['retry_at' => null]);
        }

        DB::afterCommit(fn () => defer(function () {
            foreach (Marketplaces::where('active', true)->get() as $marketplace) {
                app(self::class)->run($marketplace, 20, false);
            }
        }, 'pazaryeri-degisiklik')->always());
    }

    /** @return bool başka bir eşitleme sürüyorsa false */
    public function run(Marketplaces $marketplace, int $seconds = 40, bool $full = true): bool
    {
        $lock = Cache::lock("pazaryeri-$marketplace->id", $seconds + 120);
        if (! $lock->get()) {
            return false;
        }

        try {
            $this->until = microtime(true) + $seconds;
            $error = null;
            $driver = null;
            // Bir adımdaki sorun diğerlerini durdurmaz; panelde ilk hata görünür.
            $step = function (callable $work) use (&$error, $marketplace) {
                try {
                    $work();
                } catch (Throwable $e) {
                    if (! $e instanceof MarketplaceException) {
                        report($e);
                    }
                    $error ??= $e instanceof MarketplaceException ? $e->getMessage() : $marketplace->name.' yanıtı işlenemedi.';
                }
            };

            $step(function () use ($marketplace, &$driver) {
                $driver = $marketplace->refresh()->driver();
            });
            if ($driver) {
                $step(fn () => $this->tasks($marketplace, $driver));
                if ($full) {
                    // Satılan ürünün stoğu yeniden bildirilmesin diye siparişler stoktan önce alınır.
                    $step(fn () => $this->orders($marketplace, $driver));
                    $step(fn () => $this->claims($marketplace, $driver));
                }
                $step(fn () => $this->expand($marketplace));
                $step(fn () => $this->link($marketplace, $driver));
                $step(fn () => $this->approvals($marketplace, $driver));
                $step(fn () => $this->toggle($marketplace, $driver, true));
                $step(fn () => $this->prices($marketplace, $driver));
                $step(fn () => $this->toggle($marketplace, $driver, false));
                $step(fn () => $this->clean($marketplace));
            }

            $marketplace->update(['error' => $error ? mb_substr($error, 0, 500) : null] + ($full ? ['synced_at' => now()] : []));
        } finally {
            $lock->release();
        }

        return true;
    }

    private function expired(): bool
    {
        return microtime(true) > $this->until;
    }

    /** Pazaryerinin sıraya aldığı işlerin sonucu. */
    private function tasks(Marketplaces $marketplace, MarketplaceDriver $driver): void
    {
        foreach ($marketplace->tasks()->orderBy('id')->limit(30)->get() as $task) {
            if ($this->expired()) {
                return;
            }

            $failures = $driver->task($task->remote_id);
            if ($failures === null) {
                if ($task->created_at->gt(now()->subHours(6))) {
                    continue;
                }
                $failures = []; // Sonuç bildirilmedi; ilanın durumu yeniden sorulur.
            }

            $listings = MarketplaceListings::whereKey($task->listings)->get()->keyBy($driver->key);
            if ($task->kind === 'create') {
                MarketplaceListings::whereKey($task->listings)->where('state', 'sent')->update(['state' => 'pending', 'message' => null, 'checked_at' => null]);
            }
            foreach ($failures as $key => $reason) {
                $values = ['message' => mb_substr($reason, 0, 1000)] + match ($task->kind) {
                    'create' => ['state' => 'error'],
                    'prices' => ['sent_stock' => null, 'sent_price' => null, 'sent_list' => null, 'retry_at' => now()->addMinutes(30)],
                    default => ['sent_open' => $task->kind === 'open' ? false : null, 'retry_at' => now()->addMinutes(30)],
                };
                ($listings[$key] ?? null)?->update($values);
            }
            $task->delete();
        }
    }

    /** Satışa açılan ürüne sonradan eklenen seçenekler de ilan olur. */
    private function expand(Marketplaces $marketplace): void
    {
        $listed = MarketplaceListings::where('marketplace_id', $marketplace->id)->where('enabled', true)->select('product_id');
        $missing = Products::whereIn('parent_id', $listed)
            ->whereNotIn('id', MarketplaceListings::where('marketplace_id', $marketplace->id)->select('product_id'))->get();

        foreach ($missing as $variant) {
            $this->add($marketplace, $variant);
        }
    }

    public static function add(Marketplaces $marketplace, Products $product): void
    {
        MarketplaceListings::firstOrCreate(['marketplace_id' => $marketplace->id, 'product_id' => $product->id], [
            'sku' => mb_substr($product->code, 0, 40).'-'.$product->id, 'barcode' => $product->barcode, 'enabled' => true, 'state' => 'new',
        ]);
    }

    /** Pazaryerinde zaten olan ürün eşleştirilir, olmayan oluşturulur. */
    private function link(Marketplaces $marketplace, MarketplaceDriver $driver): void
    {
        $builder = new ListingBuilder($marketplace, $driver);
        $items = $sent = [];
        $listings = $this->listings($marketplace)->where('state', 'new')->where('enabled', true)->orderBy('id')->limit(100)->get();

        foreach ($listings as $listing) {
            if ($this->expired()) {
                break;
            }
            if (! $listing->product) {
                $listing->delete();

                continue;
            }

            $listing->fill(['barcode' => $listing->product->barcode, 'message' => null]);
            try {
                if ($listing->barcode || $driver->key === 'sku') {
                    if ($found = $driver->lookup($listing)) {
                        $listing->fill(['state' => $found['state'], 'sent_open' => $found['open'], 'message' => $found['message'], 'checked_at' => now()])->save();

                        continue;
                    }
                }

                $want = $this->desired($marketplace, $listing);
                if (! $want['open']) {
                    // Mağazada kapalı ürün açılınca gönderilir.
                    $listing->fill(['message' => 'Ürün mağazada kapalı, açılınca gönderilir.'])->save();

                    continue;
                }
                $items[] = $builder->build($listing, ['stock' => $want['stock'], 'price' => $want['price'], 'list' => $want['list']]);
                $sent[] = $listing->id;
                $listing->save();
            } catch (MarketplaceException $e) {
                $listing->fill(['state' => 'error', 'message' => mb_substr($e->getMessage(), 0, 1000)])->save();
            }
        }

        foreach (array_chunk($items, 100, true) as $chunk) {
            $ids = array_values(array_intersect_key($sent, $chunk));
            $this->task($marketplace, 'create', $driver->create(array_values($chunk)), $ids);
            MarketplaceListings::whereKey($ids)->update(['state' => 'sent', 'sent_open' => true]);
        }
    }

    private function approvals(Marketplaces $marketplace, MarketplaceDriver $driver): void
    {
        $listings = $this->listings($marketplace)->whereIn('state', ['pending', 'rejected'])
            ->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<=', now()->subSeconds($driver->approvalInterval)))
            ->orderBy('checked_at')->limit(100)->get();

        foreach ($listings as $listing) {
            if ($this->expired()) {
                return;
            }
            $found = $driver->lookup($listing);
            if ($found) {
                $listing->update(['state' => $found['state'], 'sent_open' => $found['open'], 'message' => $found['message'], 'checked_at' => now()]);
            } elseif ($listing->created_at->lt(now()->subDay()) && $listing->state === 'pending') {
                $listing->update(['state' => 'new', 'checked_at' => now()]);
            } else {
                $listing->update(['checked_at' => now()]);
            }
        }
    }

    /** İlanın olması gereken hali. @return array{open:bool,stock:int,price:float,list:float} */
    private function desired(Marketplaces $marketplace, MarketplaceListings $listing): array
    {
        $product = $listing->product;
        $open = $listing->enabled && $product && $product->status && $product->price;
        $rate = 1 + (float) $marketplace->option('markup') / 100;
        $price = round((float) $product?->price?->sale_price * $rate, 2);

        return [
            'open' => (bool) $open,
            'stock' => $open ? min(20000, max(0, $product->stock - (int) $marketplace->option('reserve'))) : 0,
            'price' => $price,
            'list' => max($price, round((float) $product?->price?->list_price * $rate, 2)),
        ];
    }

    private function prices(Marketplaces $marketplace, MarketplaceDriver $driver): void
    {
        $this->ready($marketplace)->chunkById(self::CHUNK, function (Collection $listings) use ($marketplace, $driver) {
            $rows = $sent = [];
            foreach ($listings as $listing) {
                $want = $this->desired($marketplace, $listing);
                if ($want['open']) {
                    $same = $listing->sent_stock === $want['stock'] && abs($listing->sent_price - $want['price']) < 0.005 && abs($listing->sent_list - $want['list']) < 0.005;
                } else {
                    // Kapanan ilanda yalnızca stok sıfırlanır; fiyatı olduğu gibi kalır.
                    $same = $listing->sent_stock === 0 || $listing->sent_open === false;
                    $want['price'] = $listing->sent_price ?? $want['price'];
                    $want['list'] = $listing->sent_list ?? $want['list'];
                    $same = $same || $want['price'] <= 0;
                }
                if (! $same) {
                    $rows[] = ['sku' => $listing->sku, 'barcode' => $listing->barcode] + array_intersect_key($want, ['stock' => 1, 'price' => 1, 'list' => 1]);
                    $sent[$listing->id] = ['sent_stock' => $want['stock'], 'sent_price' => $want['price'], 'sent_list' => $want['list'], 'message' => null];
                }
            }

            if ($rows) {
                $this->task($marketplace, 'prices', $driver->prices($rows), array_keys($sent));
                foreach ($sent as $id => $values) {
                    MarketplaceListings::whereKey($id)->update($values);
                }
            }

            return ! $this->expired();
        });
    }

    /** Satışa açma stoktan önce, kapatma stok sıfırlandıktan sonra yapılır. */
    private function toggle(Marketplaces $marketplace, MarketplaceDriver $driver, bool $open): void
    {
        $this->ready($marketplace)->where(fn ($q) => $open ? $q->where('sent_open', false) : $q->whereNull('sent_open')->orWhere('sent_open', true))
            ->chunkById(self::CHUNK, function (Collection $listings) use ($marketplace, $driver, $open) {
                $listings = $listings->filter(fn ($l) => $this->desired($marketplace, $l)['open'] === $open);
                if ($listings->isEmpty()) {
                    return ! $this->expired();
                }
                if ($driver->canToggle) {
                    $this->task($marketplace, $open ? 'open' : 'close', $driver->toggle($listings->pluck($driver->key)->all(), $open), $listings->modelKeys());
                }
                MarketplaceListings::whereKey($listings->modelKeys())->update(['sent_open' => $open] + ($open ? ['sent_stock' => null] : []));

                return ! $this->expired();
            });
    }

    /** Mağazadan silinen ürünün ilanı kapatıldıktan sonra listeden düşer. */
    private function clean(Marketplaces $marketplace): void
    {
        MarketplaceListings::where('marketplace_id', $marketplace->id)->whereDoesntHave('product')
            ->where(fn ($q) => $q->whereIn('state', ['new', 'error', 'rejected'])->orWhere('sent_open', false))->delete();
    }

    private function listings(Marketplaces $marketplace)
    {
        return MarketplaceListings::with('product.price', 'product.parent.images', 'product.images', 'product.category', 'product.sub_category')->where('marketplace_id', $marketplace->id);
    }

    private function ready(Marketplaces $marketplace)
    {
        return MarketplaceListings::with('product.price')->where('marketplace_id', $marketplace->id)->where('state', 'active')
            ->where(fn ($q) => $q->whereNull('retry_at')->orWhere('retry_at', '<=', now()));
    }

    private function task(Marketplaces $marketplace, string $kind, string $remoteId, array $listings): void
    {
        if ($remoteId !== '') {
            MarketplaceTasks::create(['marketplace_id' => $marketplace->id, 'kind' => $kind, 'remote_id' => $remoteId, 'listings' => $listings]);
        }
    }

    private function orders(Marketplaces $marketplace, MarketplaceDriver $driver): void
    {
        $marketplace->orders_from ?? $marketplace->update(['orders_from' => now()]);
        $start = now();
        // Geç görünen paketler için aralıklar üst üste bindirilir; aynı paket iki kez gelirse yalnızca güncellenir.
        $from = ($marketplace->orders_at ?? $marketplace->orders_from)->copy()->subHours(4)->max(now()->subDays(29));

        while ($from->lt($start)) {
            $to = $from->copy()->addDays($driver->orderDays)->min($start);
            // Bölünen paketin eskisi stoğu bıraktıktan sonra yenileri işlenir.
            $orders = collect($driver->orders($from, $to))->sortBy(fn (RemoteOrder $o) => $o->status === Bookings::CANCELLED ? 0 : 1);
            foreach ($orders as $order) {
                $this->orders->importMarketplaceOrder($marketplace, $order);
            }
            $marketplace->update(['orders_at' => $to]);
            $from = $to;
        }
    }

    private function claims(Marketplaces $marketplace, MarketplaceDriver $driver): void
    {
        foreach ($driver->claims(now()->subDays(29)->max($marketplace->orders_from ?? now())) as $claim) {
            $this->orders->importMarketplaceClaim($marketplace, $claim);
        }
    }

    /** Bütün ilanlara stok ve fiyat yeniden gönderilir; pazaryeri panelinde elle yapılan değişiklikler düzelir. */
    public function resend(Marketplaces $marketplace): void
    {
        MarketplaceListings::where('marketplace_id', $marketplace->id)->where('state', 'active')->where(fn ($q) => $q->whereNull('sent_open')->orWhere('sent_open', true))
            ->update(['sent_stock' => null, 'retry_at' => null]);
        MarketplaceListings::where('marketplace_id', $marketplace->id)->where('state', 'error')->update(['state' => 'new']);
    }

    /** "Hazırlanıyor": önce pazaryerine bildirilir. */
    public function prepare(Bookings $booking, string $actor): void
    {
        $booking->marketplace->driver()->accept($booking);
        $this->orders->prepare($booking, $actor);
    }

    public function cancel(Bookings $booking, string $reason, string $actor): void
    {
        $driver = $booking->marketplace->driver();
        if (! $driver->canReject || ! isset($driver->reasons()[$reason])) {
            throw new MarketplaceException('Pazaryerine bildirilecek iptal nedenini seçin.');
        }
        if (! in_array($booking->status, [Bookings::RECEIVED, Bookings::PREPARING])) {
            throw new MarketplaceException('Bu sipariş artık iptal edilemez.');
        }
        $driver->reject($booking, $reason);
        $this->orders->cancel($booking, $actor);
    }

    public function completeReturn(ReturnRequests $return, bool $restock, string $actor): void
    {
        if ($return->status !== 'waiting') {
            throw new MarketplaceException('Ürün size ulaşınca pazaryeri onayınızı ister, düğme o zaman çalışır.');
        }
        $return->booking->marketplace->driver()->approveClaim($return->marketplace_claim, $return->marketplace_items ?? []);
        $this->orders->completeReturn($return, false, $restock, $actor);
    }
}
