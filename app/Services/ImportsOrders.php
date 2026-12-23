<?php

namespace App\Services;

use App\Models\Bookings;
use App\Models\MarketplaceListings;
use App\Models\Marketplaces;
use App\Models\Products;
use App\Models\ReturnRequests;
use App\Services\Marketplaces\RemoteClaim;
use App\Services\Marketplaces\RemoteOrder;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Pazaryerinden gelen sipariş ve iadelerin OrderService içindeki bölümü. */
trait ImportsOrders
{
    /** Yeni paketi sipariş olarak açar, bilineni ilerletir. Aynı paket birden çok kez verilebilir. */
    public function importMarketplaceOrder(Marketplaces $marketplace, RemoteOrder $order): ?Bookings
    {
        $booking = Bookings::where('marketplace_id', $marketplace->id)->where('marketplace_package', $order->package)->first();

        if (! $booking) {
            // Bağlantı kurulmadan önceki siparişlerin stoğu zaten elle düşülmüştür; iptal edilmiş paketin de etkisi yoktur.
            if ($order->status === Bookings::CANCELLED || $order->placedAt->lt($marketplace->orders_from)) {
                return null;
            }
            $booking = DB::transaction(fn () => $this->openMarketplaceOrder($marketplace, $order));
            $this->notifier->marketplaceOrder($booking);
        }

        DB::transaction(fn () => $this->advanceMarketplaceOrder($this->lock($booking), $marketplace, $order));

        return $booking->refresh();
    }

    private function openMarketplaceOrder(Marketplaces $marketplace, RemoteOrder $order): Bookings
    {
        $cut = fn (array $values, array $limits) => collect($limits)->map(fn ($max, $key) => mb_substr(trim((string) ($values[$key] ?? '')), 0, $max))->all();
        $limits = ['name' => 50, 'surname' => 50, 'phone' => 20, 'city' => 50, 'district' => 50, 'address' => 500, 'zip_no' => 11];
        $shipping = $cut($order->shipping, $limits + ['email' => 150]);
        $billing = $cut($order->billing, $limits + ['firm_name' => 150, 'tax_authority' => 50, 'tax_no' => 50]);
        $total = round(collect($order->lines)->sum(fn ($l) => $l['price'] * $l['quantity']), 2);

        $booking = Bookings::create([
            'request_id' => 'B'.Str::upper(Str::random(12)), 'order_no' => $this->orderNo(), 'public_token' => Str::random(40),
            'marketplace_id' => $marketplace->id, 'marketplace_order' => mb_substr($order->number, 0, 40), 'marketplace_package' => $order->package,
            'total_price' => $total, 'grand_total' => $total, 'total_earning' => 0,
            'payment_method' => 'marketplace', 'payment_status' => 'paid', 'paid_at' => $order->placedAt, 'stock_reserved' => true, 'status' => Bookings::RECEIVED,
            'created_at' => $order->placedAt,
        ] + collect($shipping)->except('email')->mapWithKeys(fn ($v, $k) => ["ship_$k" => $v])->all());

        $booking->contact()->create(collect($shipping)->only('name', 'surname', 'phone', 'email')->all());
        $booking->billing()->create(['type' => $billing['firm_name'] !== '' ? 'company' : 'individual'] + $billing);
        $booking->payments()->create(['method' => 'marketplace', 'amount' => $total, 'paid_amount' => $total, 'status' => 'paid', 'paid_at' => $order->placedAt]);
        $this->log($booking, "$marketplace->name siparişi alındı (no: $order->number).", $marketplace->name);

        $earning = 0;
        foreach ($order->lines as $line) {
            $product = $this->marketplaceProduct($marketplace, $line);
            $lineTotal = round($line['price'] * $line['quantity'], 2);
            $lineEarning = $product ? round($lineTotal - (float) $product->price?->purchase_price * $line['quantity'], 2) : 0;
            $earning += $lineEarning;
            $taken = min(max(0, $product->stock ?? 0), $line['quantity']);

            $booking->booking_items()->create([
                'product_id' => $product?->id, 'product_name' => mb_substr($line['name'] ?: ($product->name ?? 'Ürün'), 0, 191), 'variant' => mb_substr($line['variant'] ?: ($product?->variant_text ?? ''), 0, 120) ?: null,
                'quantity' => $line['quantity'], 'unit_price' => $line['price'], 'total_price' => $lineTotal, 'total_earning' => $lineEarning,
                'marketplace_line' => mb_substr($line['id'], 0, 40), 'stock_taken' => $taken,
            ]);

            if (! $product) {
                $this->log($booking, 'DİKKAT: "'.$line['name'].'" mağazadaki bir ürünle eşleşmedi (barkod: '.($line['barcode'] ?: 'yok').'). Stok düşülmedi.');
            } else {
                $product->decrement('stock', $taken);
                if ($taken < $line['quantity']) {
                    $this->log($booking, 'DİKKAT: '.$product->name.' '.$product->variant_text.' için stok yetersiz. '.$line['quantity'].' adet satıldı, stokta '.$taken.' vardı.');
                }
            }
        }
        $booking->update(['total_earning' => $earning]);

        return $booking;
    }

    /** Satır önce ilan kaydından, sonra ürünün barkodundan bulunur. */
    private function marketplaceProduct(Marketplaces $marketplace, array $line): ?Products
    {
        $listing = fn (string $column, string $value) => $value === '' ? null : MarketplaceListings::where('marketplace_id', $marketplace->id)->where($column, $value)->value('product_id');
        $id = $listing('barcode', $line['barcode']) ?? $listing('sku', $line['sku']) ?? ($line['barcode'] === '' ? null : Products::where('barcode', $line['barcode'])->value('id'));

        return $id ? Products::with('price')->whereKey($id)->lockForUpdate()->first() : null;
    }

    /** Durum yalnızca ileri gider; panelde yapılan işlem pazaryerinin eski bilgisiyle geri alınmaz. */
    private function advanceMarketplaceOrder(Bookings $booking, Marketplaces $marketplace, RemoteOrder $order): void
    {
        $actor = $marketplace->name;
        $at = ($order->changedAt ?? now())->min(now())->max($booking->created_at);

        if ($order->status === Bookings::CANCELLED) {
            if ($booking->status < Bookings::DELIVERED) {
                $this->releaseStock($booking);
                $booking->update(['status' => Bookings::CANCELLED, 'cancel_date' => now(), 'payment_status' => 'refunded', 'refunded_total' => $booking->grand_total]);
                $this->log($booking, 'Sipariş pazaryerinde iptal edildi.', $actor);
            }

            return;
        }

        if ($order->trackingNo !== '' || $order->carrier !== '') {
            $booking->cargo()->updateOrCreate([], [
                'carrier_name' => mb_substr($order->carrier, 0, 100) ?: null, 'tracking_no' => mb_substr($order->trackingNo, 0, 100) ?: null,
                'carrier_url' => preg_match('#^https?://#i', $order->trackingUrl) ? mb_substr($order->trackingUrl, 0, 500) : null,
            ]);
        }

        if ($booking->status >= $order->status || $booking->status > Bookings::SHIPPED) {
            return;
        }

        $values = ['status' => $order->status];
        if ($order->status >= Bookings::SHIPPED && ! $booking->cargo_date) {
            $values['cargo_date'] = $at;
        }
        if ($order->status === Bookings::DELIVERED) {
            $values['delivered_at'] = $at;
        }
        $booking->update($values);
        if ($order->status >= Bookings::SHIPPED) {
            $delivered = $order->status === Bookings::DELIVERED;
            $booking->cargo()->updateOrCreate([], ['cargo_date' => $booking->cargo_date, 'state' => $delivered ? 'delivered' : 'transit', 'state_text' => $delivered ? 'Teslim edildi' : 'Yolda'] + ($delivered ? ['delivery_date' => $at] : []));
        }
        $this->log($booking, [Bookings::PREPARING => 'Sipariş hazırlanıyor.', Bookings::SHIPPED => 'Kargoya verildi.', Bookings::DELIVERED => 'Teslim edildi.'][$order->status], $actor);
    }

    public function importMarketplaceClaim(Marketplaces $marketplace, RemoteClaim $claim): void
    {
        $return = ReturnRequests::where('marketplace_claim', $claim->id)->whereHas('booking', fn ($q) => $q->where('marketplace_id', $marketplace->id))->first();

        if (! $return) {
            if ($claim->status === 'rejected' || ! $return = DB::transaction(fn () => $this->openMarketplaceClaim($marketplace, $claim))) {
                return;
            }
            $this->notifier->returnRequested($return);
        }
        if (! $return->isOpen() || $return->status === $claim->status) {
            return;
        }

        try {
            match ($claim->status) {
                // Pazaryerinin kendisi onayladı; ürün satıcıya dönmüştür.
                'completed' => $this->completeReturn($return, false, true, $marketplace->name),
                'rejected' => $this->rejectReturn($return, 'İade pazaryerinde kapandı.', $marketplace->name),
                default => $return->update(['status' => $claim->status]),
            };
        } catch (DomainException) {
            // İade bu sırada panelden sonuçlandırılmış.
        }
    }

    private function openMarketplaceClaim(Marketplaces $marketplace, RemoteClaim $claim): ?ReturnRequests
    {
        $lines = array_column($claim->items, 'line');
        $barcodes = array_filter(array_column($claim->items, 'barcode'));
        $booking = Bookings::with('booking_items.product')->where('marketplace_id', $marketplace->id)->where('marketplace_order', $claim->number)->lockForUpdate()->get()
            ->first(fn ($b) => $b->booking_items->contains(fn ($i) => in_array($i->marketplace_line, $lines, true) || in_array($i->product?->barcode, $barcodes, true)));

        // Aynı pakette açık bir talep varken ikincisi, ilki sonuçlanınca işlenir.
        if (! $booking || $booking->returns->contains(fn ($r) => $r->isOpen())) {
            return null;
        }

        $items = [];
        foreach ($booking->booking_items as $item) {
            $count = count(array_filter($claim->items, fn ($c) => $c['line'] === $item->marketplace_line || ($c['barcode'] !== '' && $c['barcode'] === $item->product?->barcode && ! $booking->booking_items->contains('marketplace_line', $c['line']))));
            if ($count = min($count, $item->returnable)) {
                $items[] = ['booking_item_id' => $item->id, 'quantity' => $count];
            }
        }
        if (! $items) {
            return null;
        }

        $return = $booking->returns()->create([
            'reason' => mb_substr($claim->reason, 0, 100) ?: 'Belirtilmedi', 'description' => mb_substr($claim->note, 0, 1000) ?: null, 'status' => $claim->status === 'waiting' ? 'waiting' : 'approved',
            'marketplace_claim' => $claim->id, 'marketplace_items' => array_column($claim->items, 'id'),
        ]);
        $return->items()->createMany($items);
        $booking->update(['status' => Bookings::RETURN_REQUESTED, 'delivered_at' => $booking->delivered_at ?? now()]);
        $this->log($booking, "İade talebi açıldı: $return->reason", $marketplace->name);

        return $return;
    }
}
