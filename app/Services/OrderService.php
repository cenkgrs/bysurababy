<?php

namespace App\Services;

use App\Models\BookingItems;
use App\Models\Bookings;
use App\Models\Payments;
use App\Models\Products;
use App\Models\Refunds;
use App\Models\ReturnRequests;
use App\Services\Marketplaces\MarketplaceSync;
use App\Services\Payments\IyzicoGateway;
use App\Services\Payments\PaymentManager;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Siparişin yaşam döngüsü. Durum değişiklikleri yalnızca buradan yapılır; stok, iade ve bildirimler
 * böylece her zaman birlikte ilerler. Kural ihlalleri DomainException olarak kullanıcıya gösterilir.
 */
class OrderService
{
    use ImportsOrders;

    public function __construct(private PaymentManager $payments, private Notifier $notifier) {}

    /** Sepeti siparişe çevirir ve stoğu ayırır. */
    public function place(Cart $cart, array $data, ?int $userId, string $ip): Bookings
    {
        $gateway = $this->payments->get($data['payment_method']);

        return DB::transaction(function () use ($cart, $data, $userId, $ip, $gateway) {
            $lines = $cart->lines();
            // Eş zamanlı siparişler aynı stoğu iki kez satmasın diye satırlar kilitlenir.
            $products = Products::whereIn('id', $lines->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($lines as $id => $line) {
                if (($products[$id]->stock ?? 0) < $line['quantity']) {
                    throw new DomainException($line['product']->name.' için yeterli stok kalmadı. Lütfen sepetinizi kontrol edin.');
                }
            }

            $total = $cart->total();
            $cargo = $cart->cargoPrice();
            $fee = $gateway->fee();
            $shipping = $data['shipping'];

            $booking = Bookings::create([
                'request_id' => 'B'.Str::upper(Str::random(12)),
                'order_no' => $this->orderNo(),
                'public_token' => Str::random(40),
                'user_id' => $userId,
                'address_id' => $data['address_id'] ?? null,
                'cargo_price' => $cargo,
                'payment_fee' => $fee,
                'total_price' => $total,
                'grand_total' => round($total + $cargo + $fee, 2),
                'total_earning' => 0,
                'payment_method' => $gateway->key(),
                'payment_status' => 'pending',
                'stock_reserved' => true,
                'status' => $gateway->key() === 'cod' ? Bookings::RECEIVED : Bookings::AWAITING_PAYMENT,
                'ship_name' => $shipping['name'],
                'ship_surname' => $shipping['surname'],
                'ship_phone' => $shipping['phone'],
                'ship_city' => $shipping['city'],
                'ship_district' => $shipping['district'],
                'ship_zip_no' => $shipping['zip_no'] ?? null,
                'ship_address' => $shipping['address'],
                'customer_note' => $data['note'] ?? null,
                'contract_accepted_at' => now(),
                'ip' => $ip,
            ]);

            $booking->contact()->create($data['contact']);
            $booking->billing()->create($data['billing'] + ['phone' => $data['contact']['phone']]);

            $earning = 0;
            foreach ($lines as $id => $line) {
                $lineEarning = round(($line['price'] - (float) $line['product']->price->purchase_price) * $line['quantity'], 2);
                $earning += $lineEarning;

                $booking->booking_items()->create([
                    'product_id' => $id,
                    'product_name' => $line['product']->name,
                    'variant' => $line['product']->variant_text ?: null,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['price'],
                    'total_price' => $line['total'],
                    'total_earning' => $lineEarning,
                ]);

                $products[$id]->decrement('stock', $line['quantity']);
            }

            $booking->update(['total_earning' => $earning]);
            MarketplaceSync::changed();

            if (! $gateway->online()) {
                $booking->payments()->create(['method' => $gateway->key(), 'amount' => $booking->grand_total]);
                $this->log($booking, 'Sipariş oluşturuldu ('.$gateway->title().').');
                $this->notifier->orderPlaced($booking);
            }

            return $booking;
        });
    }

    /** Bekleyen iyzico ödemesinin sonucunu işler. Aynı ödeme için birden çok kez çağrılabilir. */
    public function settleIyzico(Payments $payment): Bookings
    {
        if ($payment->status !== 'paid') {
            $result = app(IyzicoGateway::class)->result($payment);
            $this->applyIyzicoResult($payment->id, $result);
        }

        return $payment->booking()->first();
    }

    private function applyIyzicoResult(int $paymentId, array $result): void
    {
        $data = $result['data'];

        DB::transaction(function () use ($paymentId, $result, $data) {
            $payment = Payments::whereKey($paymentId)->lockForUpdate()->first();
            $booking = Bookings::where('request_id', $payment->request_id)->lockForUpdate()->first();

            // Tarayıcı dönüşü ile iyzico bildirimi aynı anda gelebilir; ilk gelen işler.
            if ($payment->status === 'paid') {
                return;
            }

            if ($result['state'] === 'paid') {
                $payment->update([
                    'status' => 'paid',
                    'payment_id' => $data['paymentId'],
                    'paid_amount' => $data['paidPrice'],
                    'installment' => $data['installment'] ?? 1,
                    'card' => trim(($data['cardAssociation'] ?? '').(empty($data['lastFourDigits']) ? '' : ' **** '.$data['lastFourDigits'])),
                    'error' => null,
                    'paid_at' => now(),
                    'transactions' => collect($data['itemTransactions'] ?? [])->map(fn ($t) => [
                        'item_id' => $t['itemId'],
                        'transaction_id' => $t['paymentTransactionId'],
                        'paid_price' => (float) $t['paidPrice'],
                        'refunded' => 0,
                    ])->all(),
                ]);
                $this->confirmPayment($booking, 'Kart ödemesi alındı.');

                return;
            }

            if ($result['state'] === 'failed' && in_array($booking->status, [Bookings::AWAITING_PAYMENT, Bookings::INCOMPLETE])) {
                $payment->update(['status' => 'failed', 'error' => mb_substr((string) $result['error'], 0, 500)]);
                $this->abandon($booking);
            }
        });
    }

    /** Panelde havale için "Ödeme alındı". */
    public function confirmBankTransfer(Bookings $booking, string $actor): void
    {
        DB::transaction(function () use ($booking, $actor) {
            $booking = $this->lock($booking);

            if ($booking->status !== Bookings::AWAITING_PAYMENT || $booking->payment_method !== 'bank') {
                throw new DomainException('Bu sipariş ödeme beklemiyor.');
            }

            $booking->payments()->where('status', 'pending')->update(['status' => 'paid', 'paid_amount' => $booking->grand_total, 'paid_at' => now()]);
            $this->confirmPayment($booking, 'Havale / EFT ödemesi onaylandı.', $actor);
        });
    }

    private function confirmPayment(Bookings $booking, string $text, ?string $actor = null): void
    {
        $alreadyClosed = $booking->status === Bookings::CANCELLED;

        if (! $booking->stock_reserved && ! $alreadyClosed) {
            // Süresi dolduktan sonra gelen ödeme: para alındığı için sipariş geçerlidir, stok eksilse de işlenir.
            foreach ($booking->booking_items as $item) {
                $product = Products::whereKey($item->product_id)->lockForUpdate()->first();
                if (! $product || $product->stock < $item->quantity) {
                    $this->log($booking, 'DİKKAT: '.$item->name.' için stok yetersiz, müşteriyle iletişime geçin.');
                }
                $taken = min(max(0, $product->stock ?? 0), $item->quantity);
                $product?->decrement('stock', $taken);
                $item->update(['stock_taken' => $taken]);
            }
            $booking->stock_reserved = true;
            MarketplaceSync::changed();
        }

        $booking->payment_status = 'paid';
        $booking->paid_at = now();
        if (! $alreadyClosed) {
            $booking->status = Bookings::RECEIVED;
        }
        $booking->save();
        $this->log($booking, $text, $actor);

        if ($alreadyClosed) {
            $this->log($booking, 'DİKKAT: Ödeme, sipariş iptal edildikten sonra geldi. Tutarı iade edin.');
        }

        $this->notifier->orderPlaced($booking);
    }

    /** Tamamlanmayan kart ödemesi: stok serbest kalır, sipariş listelerde görünmez. */
    private function abandon(Bookings $booking): void
    {
        $this->releaseStock($booking);
        $booking->update(['status' => Bookings::INCOMPLETE, 'payment_status' => 'failed']);
    }

    /** Ödeme hiç başlatılamadığında çağrılır. */
    public function abandonFailedStart(Bookings $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking = $this->lock($booking);
            if ($booking->status === Bookings::AWAITING_PAYMENT) {
                $this->abandon($booking);
            }
        });
    }

    /**
     * Müşteri ödeme sayfasından geri döndüğünde yarım kalan denemeyi kapatır; aksi halde kendi ayırdığı stok
     * yüzünden sepeti boşalırdı. Ödeme o sırada yine de tamamlanırsa sipariş normal şekilde onaylanır.
     *
     * @return Bookings|null ödenmiş çıkan sipariş
     */
    public function closePending(string $requestId): ?Bookings
    {
        $booking = Bookings::where('request_id', $requestId)->first();

        if ($booking?->status === Bookings::AWAITING_PAYMENT && $booking->payment_method === 'iyzico') {
            if ($payment = $booking->payments()->whereNotNull('token')->latest('id')->first()) {
                $booking = $this->settleIyzico($payment);
            }
            $this->abandonFailedStart($booking);
            $booking->refresh();
        }

        return $booking?->payment_status === 'paid' ? $booking : null;
    }

    /**
     * Süresi dolan kart ödemelerini kapatır. Zamanlanmış görev olmasa da çalışsın diye
     * ödeme sayfası ve panel açılışında da çağrılır.
     */
    public function expireStale(int $limit = 5): int
    {
        $stale = Bookings::where('status', Bookings::AWAITING_PAYMENT)->where('payment_method', 'iyzico')
            ->where('created_at', '<', now()->subMinutes(config('store.payment_timeout')))->limit($limit)->get();

        foreach ($stale as $booking) {
            $payment = $booking->payments()->whereNotNull('token')->latest('id')->first();

            // Müşteri ödeyip tarayıcıyı kapatmış olabilir; kapatmadan önce iyzico'ya sorulur.
            if ($payment) {
                $result = app(IyzicoGateway::class)->result($payment);

                if ($result['state'] === 'unknown') {
                    continue;
                }

                $result['state'] = $result['state'] === 'paid' ? 'paid' : ($result['state'] === 'pending' && $booking->created_at->gt(now()->subDay()) ? 'pending' : 'failed');
                $this->applyIyzicoResult($payment->id, $result);
            } else {
                $this->abandonFailedStart($booking);
            }
        }

        return $stale->count();
    }

    public function prepare(Bookings $booking, string $actor): void
    {
        $this->move($booking, [Bookings::RECEIVED], Bookings::PREPARING, 'Sipariş hazırlanıyor.', $actor);
    }

    public function ship(Bookings $booking, ?int $carrierId, ?string $trackingNo, string $actor): void
    {
        $booking = $this->move($booking, [Bookings::RECEIVED, Bookings::PREPARING, Bookings::SHIPPED], Bookings::SHIPPED,
            'Kargoya verildi'.($trackingNo ? " (takip no: $trackingNo)." : '.'), $actor, ['cargo_date' => now()]);

        $booking->cargo()->updateOrCreate([], ['carrier_id' => $carrierId, 'tracking_no' => $trackingNo, 'cargo_date' => now(),
            'state' => null, 'state_text' => null, 'movements' => null, 'carrier_url' => null, 'error' => null, 'checked_at' => null]);
        $this->notifier->shipped($booking);
    }

    public function deliver(Bookings $booking, string $actor, ?Carbon $at = null): void
    {
        $at ??= now();
        $extra = ['delivered_at' => $at];
        if ($booking->payment_method === 'cod') {
            $extra += ['payment_status' => 'paid', 'paid_at' => now()];
        }

        $booking = $this->move($booking, [Bookings::SHIPPED], Bookings::DELIVERED, 'Teslim edildi.', $actor, $extra);
        $booking->cargo()->update(['delivery_date' => $at]);

        if ($booking->payment_method === 'cod') {
            $booking->payments()->where('status', 'pending')->update(['status' => 'paid', 'paid_amount' => $booking->grand_total, 'paid_at' => now()]);
        }
    }

    /** Kargoya verilmeden önce iptal; ödeme alındıysa otomatik iade edilir. */
    public function cancel(Bookings $booking, string $actor): void
    {
        $refund = DB::transaction(function () use ($booking, $actor) {
            $locked = $this->lock($booking);

            if (! $locked->canCancel()) {
                throw new DomainException('Bu sipariş artık iptal edilemez.');
            }

            if ($locked->status === Bookings::AWAITING_PAYMENT && $locked->payment_method === 'iyzico') {
                throw new DomainException('Kart ödemesi sonuçlanmadan sipariş iptal edilemez.');
            }

            $wasPaid = $locked->payment_status === 'paid';
            $this->releaseStock($locked);
            $locked->update(['status' => Bookings::CANCELLED, 'cancel_date' => now()]);
            $locked->payments()->where('status', 'pending')->update(['status' => 'failed', 'error' => 'Sipariş iptal edildi.']);
            $this->log($locked, 'Sipariş iptal edildi.', $actor);

            if (! $wasPaid) {
                return null;
            }

            $lines = $locked->booking_items->mapWithKeys(fn ($i) => [$i->id => $i->quantity])->all();

            return $this->queueRefund($locked, $lines + $this->cargoLine($locked), $locked->grand_total);
        });

        if ($refund) {
            $this->runRefund($refund);
        }

        $this->notifier->cancelled($booking->refresh());
    }

    /** @param array<int,int> $quantities sipariş kalemi => adet */
    public function requestReturn(Bookings $booking, array $quantities, string $reason, ?string $description): ReturnRequests
    {
        $return = DB::transaction(function () use ($booking, $quantities, $reason, $description) {
            $booking = $this->lock($booking);

            if (! $booking->canReturn()) {
                throw new DomainException('Bu sipariş için iade talebi oluşturulamaz.');
            }

            $items = [];
            foreach ($booking->booking_items as $item) {
                $quantity = (int) ($quantities[$item->id] ?? 0);
                if ($quantity < 0 || $quantity > $item->returnable) {
                    throw new DomainException('İade adedi geçersiz.');
                }
                if ($quantity > 0) {
                    $items[] = ['booking_item_id' => $item->id, 'quantity' => $quantity];
                }
            }

            if (! $items) {
                throw new DomainException('İade etmek istediğiniz ürünü seçin.');
            }

            $return = $booking->returns()->create(['reason' => $reason, 'description' => $description, 'status' => 'waiting']);
            $return->items()->createMany($items);
            $booking->update(['status' => Bookings::RETURN_REQUESTED]);
            $this->log($booking, "İade talebi oluşturuldu: $reason", 'Müşteri');

            return $return;
        });

        $this->notifier->returnRequested($return);

        return $return;
    }

    public function approveReturn(ReturnRequests $return, ?string $note, string $actor): void
    {
        $return = $this->updateReturn($return, ['waiting'], ['status' => 'approved', 'admin_note' => $note]);
        $this->log($return->booking, 'İade talebi onaylandı, ürün bekleniyor.', $actor);
        $this->notifier->returnUpdated($return);
    }

    public function rejectReturn(ReturnRequests $return, string $note, string $actor): void
    {
        $return = $this->updateReturn($return, ['waiting', 'approved'], ['status' => 'rejected', 'admin_note' => $note]);
        $return->booking->update(['status' => $return->booking->delivered_at ? Bookings::DELIVERED : Bookings::SHIPPED]);
        $this->log($return->booking, 'İade talebi reddedildi: '.$note, $actor);
        $this->notifier->returnUpdated($return);
    }

    /** Ürün depoya ulaştı: stok geri alınır ve para iade edilir. */
    public function completeReturn(ReturnRequests $return, bool $refundCargo, bool $restock, string $actor): Refunds
    {
        $refund = DB::transaction(function () use ($return, $refundCargo, $restock, $actor) {
            $return = $this->updateReturn($return, ['waiting', 'approved'], ['status' => 'completed']);
            $booking = $this->lock($return->booking);
            $lines = [];
            $amount = 0;

            foreach ($return->items as $row) {
                $item = BookingItems::whereKey($row->booking_item_id)->lockForUpdate()->first();
                $item->increment('refunded_quantity', $row->quantity);
                $lines[$item->id] = $row->quantity;
                $amount += $item->unit_price * $row->quantity;

                if ($restock) {
                    Products::whereKey($item->product_id)->increment('stock', $row->quantity);
                }
            }

            if ($refundCargo && ($cargo = $this->cargoLine($booking)) && ! $this->cargoRefunded($booking)) {
                $lines += $cargo;
                $amount += $booking->cargo_price + $booking->payment_fee;
            }

            if ($restock) {
                MarketplaceSync::changed();
            }

            $all = $booking->booking_items()->get()->every(fn ($i) => $i->returnable <= 0);
            $booking->update(['status' => $all ? Bookings::RETURNED : ($booking->delivered_at ? Bookings::DELIVERED : Bookings::SHIPPED)]);
            $this->log($booking, $all ? 'Tüm ürünler iade alındı.' : 'Ürünlerin bir kısmı iade alındı.', $actor);

            return $this->queueRefund($booking, $lines, round($amount, 2), $return->id);
        });

        $refund = $this->runRefund($refund);
        $this->notifier->returnUpdated($return->refresh());

        return $refund;
    }

    /** Para hareketi veritabanı işleminin dışında yapılır; kayıt önce yazıldığı için hiçbir iade kaybolmaz. */
    private function queueRefund(Bookings $booking, array $lines, float $amount, ?int $returnId = null): Refunds
    {
        return Refunds::create([
            'request_id' => $booking->request_id,
            'return_request_id' => $returnId,
            'amount' => $amount,
            'method' => $booking->payment_method,
            'status' => 'failed',
            'lines' => $lines,
            'note' => 'İade henüz gönderilmedi.',
        ]);
    }

    public function runRefund(Refunds $refund): Refunds
    {
        // Aynı iadeye iki kez basılırsa ikincisi hiçbir şey göndermez.
        $claimed = Refunds::whereKey($refund->id)->where('status', 'failed')->update(['status' => 'processing']);

        if (! $claimed) {
            throw new DomainException('Bu iade zaten işleniyor veya tamamlandı.');
        }

        $refund->refresh();
        $booking = Bookings::with('booking_items')->where('request_id', $refund->request_id)->first();

        try {
            $result = $this->payments->get($refund->method)->refund($booking, $refund->lines ?? [], $refund->amount);
        } catch (\Throwable $e) {
            $refund->update(['status' => 'failed', 'note' => 'Beklenmeyen hata; ödeme sağlayıcısının panelinden kontrol edin.']);
            report($e);

            return $refund;
        }

        if ($result->status === 'failed' && $result->amount > 0) {
            // Bir kısmı iade edildi: biten bölüm kapanır, kalan ayrı kayıt olarak yeniden denenebilir.
            Refunds::create(['status' => 'failed', 'lines' => $result->remaining, 'amount' => $result->remainingAmount, 'note' => $result->note]
                + $refund->only('request_id', 'return_request_id', 'method'));
            $refund->update(['status' => 'done', 'amount' => $result->amount, 'reference' => $result->reference, 'note' => null]);
        } else {
            $refund->update([
                'status' => $result->status,
                'amount' => $result->status === 'failed' ? $refund->amount : $result->amount,
                'reference' => $result->reference,
                'note' => $result->note,
                'lines' => $result->remaining ?: $refund->lines,
            ]);
        }

        $this->refreshRefunded($booking);
        $this->log($booking, match ($refund->status) {
            'done' => money($refund->amount).' ₺ iade edildi.',
            'manual' => money($refund->amount).' ₺ iade edilecek (elle).',
            default => 'İade gönderilemedi: '.$refund->note,
        });

        return $refund;
    }

    public function markRefunded(Refunds $refund, string $actor): void
    {
        if (! in_array($refund->status, ['manual', 'failed', 'processing'])) {
            throw new DomainException('Bu iade zaten tamamlandı.');
        }

        $refund->update(['status' => 'done', 'note' => 'Elle iade edildi.']);
        $booking = Bookings::where('request_id', $refund->request_id)->first();
        $this->refreshRefunded($booking);
        $this->log($booking, money($refund->amount).' ₺ elle iade edildi.', $actor);
    }

    private function refreshRefunded(Bookings $booking): void
    {
        $total = (float) $booking->refunds()->where('status', 'done')->sum('amount');
        $booking->update([
            'refunded_total' => $total,
            'payment_status' => $total <= 0 ? $booking->payment_status : ($total + 0.01 >= $booking->grand_total ? 'refunded' : 'partial_refund'),
        ]);
    }

    private function cargoLine(Bookings $booking): array
    {
        return $booking->cargo_price + $booking->payment_fee > 0 ? ['cargo' => 1] : [];
    }

    private function cargoRefunded(Bookings $booking): bool
    {
        return $booking->refunds()->get()->contains(fn ($r) => isset($r->lines['cargo']));
    }

    private function releaseStock(Bookings $booking): void
    {
        if (! $booking->stock_reserved) {
            return;
        }

        foreach ($booking->booking_items as $item) {
            Products::whereKey($item->product_id)->increment('stock', $item->stock_taken ?? $item->quantity);
        }

        $booking->update(['stock_reserved' => false]);
        MarketplaceSync::changed();
    }

    private function move(Bookings $booking, array $from, int $to, string $text, string $actor, array $extra = []): Bookings
    {
        return DB::transaction(function () use ($booking, $from, $to, $text, $actor, $extra) {
            $booking = $this->lock($booking);

            if (! in_array($booking->status, $from)) {
                throw new DomainException('"'.$booking->status_text.'" durumundaki siparişte bu işlem yapılamaz.');
            }

            $booking->update(['status' => $to] + $extra);
            $this->log($booking, $text, $actor);

            return $booking;
        });
    }

    private function updateReturn(ReturnRequests $return, array $from, array $values): ReturnRequests
    {
        return DB::transaction(function () use ($return, $from, $values) {
            $return = ReturnRequests::whereKey($return->id)->lockForUpdate()->first();

            if (! in_array($return->status, $from)) {
                throw new DomainException('Bu iade talebi zaten sonuçlandırılmış.');
            }

            $return->update($values);

            return $return;
        });
    }

    private function lock(Bookings $booking): Bookings
    {
        return Bookings::whereKey($booking->id)->lockForUpdate()->firstOrFail();
    }

    private function log(Bookings $booking, string $text, ?string $actor = null): void
    {
        $booking->events()->create(['text' => mb_substr($text, 0, 500), 'actor' => $actor]);
    }

    private function orderNo(): string
    {
        do {
            // Karışan karakterler (0/O, 1/I) kullanılmaz; müşteri numarayı telefonda okuyabilir.
            $no = '';
            for ($i = 0; $i < 8; $i++) {
                $no .= '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)];
            }
        } while (Bookings::where('order_no', $no)->exists());

        return $no;
    }
}
