<?php

namespace App\Services\Invoices;

use App\Models\Bookings;
use App\Models\Carriers;
use App\Models\Invoices;
use App\Services\Marketplaces\MarketplaceException;
use App\Services\Notifier;
use App\Services\Payments\PaymentManager;
use App\Support\DemoMode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Siparişin faturası. Fatura kaydı entegratöre gitmeden önce yazılır; yanıt gelmezse aynı ETTN ile sorulup denendiği için
 * bir siparişe iki fatura kesilmez. Kesildikten sonraki işler (durum, PDF, e-posta, pazaryeri) advance() ile adım adım yürür.
 */
class InvoiceService
{
    private const FOLDER = 'faturalar';

    public function __construct(private Notifier $notifier) {}

    /** Seçili ve bilgisi girilmiş entegratörün adı. */
    public static function driverKey(): ?string
    {
        $key = setting('invoice_driver');

        return match (true) {
            $key === 'deneme' => DemoMode::local() ? $key : null,
            $key === 'nilvera' => setting('nilvera_api_key') ? $key : null,
            default => null,
        };
    }

    public function driver(?string $key = null): InvoiceDriver
    {
        $class = config('invoices.drivers.'.($key ?? self::driverKey()));

        return $class ? new $class : throw new InvoiceException('Önce Ayarlar > Fatura sayfasından entegratör bilgilerini girin.');
    }

    /** Sipariş ilerleyince veya iptal olunca, yanıt gönderildikten sonra faturası kesilir ya da iptal edilir. */
    public static function statusChanged(Bookings $booking): void
    {
        $issue = in_array($booking->status, $booking->marketplace_id ? [Bookings::PREPARING, Bookings::SHIPPED] : [Bookings::SHIPPED]);
        $cancel = $booking->status === Bookings::CANCELLED;

        if (! self::driverKey() || ! ($issue && setting('invoice_auto') === 'ship' || $cancel && setting('invoice_auto_cancel'))) {
            return;
        }
        $id = $booking->id;
        DB::afterCommit(fn () => defer(fn () => rescue(fn () => $cancel ? app(self::class)->cancelFor(Bookings::find($id)) : app(self::class)->issueFor(Bookings::find($id))))->always());
    }

    private function issueFor(Bookings $booking): void
    {
        // Hazırlanan pazaryeri paketinin kargosu henüz belli değilse kargoya verilince kesilir.
        if ($booking->invoice || ($booking->status === Bookings::PREPARING && ! $this->transporter($booking))) {
            return;
        }
        try {
            $this->issue($booking);
        } catch (InvoiceException) {
            // Neden kesilemediği fatura kaydında ve panelde yazar.
        }
    }

    private function cancelFor(Bookings $booking): void
    {
        $invoice = $booking->invoice;
        if ($invoice?->cancellable && ! $invoice->to_company) {
            try {
                $this->cancel($invoice);
            } catch (InvoiceException) {
                // Panelde "iptal edilecek" olarak görünmeye devam eder.
            }
        }
    }

    /**
     * Faturanın içeriği. Fiyatlar KDV dahildir; matrah ve KDV her satırda kuruşa yuvarlanır, toplam sipariş tutarını tutar.
     *
     * @param  string|null  $carrier  kargoya verilmemiş siparişte taşıyacak firma (Carriers kimliği veya "none")
     */
    public function draft(Bookings $booking, ?string $carrier = null): array
    {
        $driver = $this->driver();
        if (! in_array($booking->status, Bookings::INVOICEABLE)) {
            throw new InvoiceException('"'.$booking->short_status.'" durumundaki siparişe fatura kesilemez.');
        }
        $booking->loadMissing('booking_items.product', 'billing', 'contact', 'cargo.carrier', 'marketplace', 'refunds');

        $lines = $this->lines($booking);
        if (! $lines) {
            throw new InvoiceException('Faturalanacak ürün kalmadı, hepsi iade edilmiş.');
        }

        $buyer = $this->buyer($booking);
        $alias = $buyer['tax_no'] === config('invoices.consumer_tax_no') ? null : $driver->taxpayer($buyer['tax_no']);
        $company = $driver->company();
        $transporter = $this->transporter($booking, $carrier) ?? ($carrier === 'none' || $booking->cargo?->cargo_date && ! $booking->cargo->carrier_label ? [$company['name'], $company['tax_no']] : null);

        // Taşıyıcı bilgisi internet satışındaki e-Arşiv faturada zorunludur, e-Faturada yer almaz.
        if (! $transporter && ! $alias) {
            $name = $booking->cargo?->carrier_label;
            throw new InvoiceException($name ? "Faturada $name firmasının vergi numarası yazmalı. Kargo Firmaları sayfasından girin." : 'Siparişi taşıyacak kargo firmasını seçin.');
        }

        $sum = fn (string $key) => round(array_sum(array_column($lines, $key)), 2);
        $market = $booking->marketplace;

        return [
            'kind' => $alias ? 'einvoice' : 'earchive',
            'alias' => $alias,
            'order_no' => $booking->marketplace_order ?: $booking->order_no,
            'order_date' => $booking->created_at->format('Y-m-d\TH:i:s'),
            'issued_at' => now()->format('Y-m-d\TH:i:s'),
            'company' => $company,
            'buyer' => $buyer,
            'internet' => [
                'site' => $market ? config("marketplaces.drivers.$market->driver.site", config('app.url')) : config('app.url'),
                'method' => $booking->payment_method,
                'method_name' => PaymentManager::label($booking->payment_method),
                'agent' => $market?->name ?? ($booking->payment_method === 'iyzico' ? 'iyzico' : ''),
                'paid_at' => ($booking->paid_at ?? now())->format('Y-m-d\TH:i:s'),
            ],
            'transporter' => ['name' => $transporter[0] ?? '', 'tax_no' => $transporter[1] ?? '', 'date' => ($booking->cargo?->cargo_date ?? now())->format('Y-m-d\TH:i:s')],
            'lines' => $lines,
            'net' => $sum('net'), 'vat' => $sum('vat'), 'total' => $sum('total'),
            'notes' => array_values(array_filter([(string) setting('invoice_note'), $alias ? '' : 'Bu satış internet üzerinden yapılmıştır.'])),
        ];
    }

    private function lines(Bookings $booking): array
    {
        $lines = [];
        $add = function (string $code, string $name, int $quantity, float $price, int $rate) use (&$lines) {
            $total = round($price * $quantity, 2);
            $net = round($total / (1 + $rate / 100), 2);
            $lines[] = ['code' => $code, 'name' => $name, 'quantity' => $quantity, 'price' => $price, 'vat_rate' => $rate, 'net' => $net, 'vat' => round($total - $net, 2), 'total' => $total];
        };

        foreach ($booking->booking_items as $item) {
            if ($item->returnable > 0) {
                $add((string) $item->product?->code, $item->name.($item->variant ? " ($item->variant)" : ''), $item->returnable, $item->unit_price, $this->vat($item));
            }
        }
        if ($lines && ! $booking->refunds->contains(fn ($r) => isset($r->lines['cargo']))) {
            foreach (['Kargo bedeli' => $booking->cargo_price, 'Hizmet bedeli' => $booking->payment_fee] as $name => $price) {
                if ($price > 0) {
                    $add('', $name, 1, $price, (int) setting('invoice_service_vat'));
                }
            }
        }

        return $lines;
    }

    private function vat($item): int
    {
        $rate = $item->product?->vat_rate ?? $item->booking->marketplace?->option('vat_rate') ?? setting('invoice_vat');
        if (! is_numeric($rate)) {
            throw new InvoiceException("\"$item->name\" ürününün KDV oranı yazılmamış. Ürün sayfasından girin veya Ayarlar > Fatura'dan varsayılan oranı seçin.");
        }
        if ((int) $rate === 0) {
            throw new InvoiceException("\"$item->name\" KDV'den istisna. İstisna kodu gerektiği için bu faturayı entegratörünüzden kesip PDF olarak yükleyin.");
        }

        return (int) $rate;
    }

    private function buyer(Bookings $booking): array
    {
        $b = $booking->billing ?? throw new InvoiceException('Siparişin fatura adresi yok.');
        $company = $b->type === 'company';
        $taxNo = preg_replace('/\D/', '', (string) $b->tax_no);

        if ($company && ! in_array(strlen($taxNo), [10, 11])) {
            throw new InvoiceException('Şirketin vergi numarası eksik veya hatalı. Fatura bilgilerini düzeltin.');
        }
        $buyer = [
            'name' => $company ? (string) $b->firm_name : trim("$b->name $b->surname"),
            // Kimlik numarası nihai tüketiciden istenmez; pazaryeri bildirmişse yazılır.
            'tax_no' => $company || strlen($taxNo) === 11 ? $taxNo : config('invoices.consumer_tax_no'),
            'tax_office' => $company ? (string) $b->tax_authority : '',
            'address' => (string) $b->address, 'district' => (string) $b->district, 'city' => (string) $b->city, 'zip_no' => (string) $b->zip_no,
            'phone' => (string) ($b->phone ?: $booking->contact?->phone), 'email' => $booking->marketplace_id ? '' : (string) $booking->contact?->email,
        ];
        foreach (['name' => 'adı', 'address' => 'adresi', 'district' => 'ilçesi', 'city' => 'ili'] as $field => $label) {
            if (trim($buyer[$field]) === '') {
                throw new InvoiceException("Alıcının $label eksik. Fatura bilgilerini düzeltin.");
            }
        }

        return $buyer;
    }

    /** @return array{0:string,1:string}|null [unvan, vergi no] */
    private function transporter(Bookings $booking, ?string $carrier = null): ?array
    {
        $cargo = $booking->cargo;
        if ($cargo?->carrier_name) {
            return Carriers::knownLegal($cargo->carrier_name) ?? $this->carrier($carrier);
        }

        return $cargo?->carrier ? $cargo->carrier->legal : $this->carrier($carrier);
    }

    private function carrier(?string $id): ?array
    {
        return $id && $id !== 'none' ? Carriers::find($id)?->legal : null;
    }

    /** Faturayı keser; daha önce kesilememişse aynı kaydı yeniden dener. */
    public function issue(Bookings $booking, ?string $carrier = null): Invoices
    {
        $key = self::driverKey() ?? throw new InvoiceException('Önce Ayarlar > Fatura sayfasından entegratör bilgilerini girin.');

        $invoice = DB::transaction(function () use ($booking, $key) {
            Bookings::whereKey($booking->id)->lockForUpdate()->first();
            $invoice = $booking->invoices()->where('state', '!=', 'cancelled')->first();

            if ($invoice && ! ($invoice->state === 'failed' || ($invoice->state === 'sending' && $invoice->updated_at->lt(now()->subMinutes(2))))) {
                throw new InvoiceException($invoice->state === 'sending' ? 'Fatura şu anda kesiliyor.' : 'Bu siparişin faturası zaten var.');
            }
            // Başka entegratörde yarım kalan fatura orada sonuçlanmalıdır.
            if ($invoice?->tried_at && $invoice->driver !== $key) {
                throw new InvoiceException('Bu fatura önceki entegratörde yarım kalmış. Orada kesilip kesilmediğine bakın.');
            }
            $invoice ??= new Invoices(['request_id' => $booking->request_id, 'uuid' => (string) Str::uuid()]);
            $invoice->fill(['driver' => $key, 'state' => 'sending', 'error' => null, 'updated_at' => now()])->save();

            return $invoice;
        });

        try {
            $this->transmit($invoice, $booking, $carrier);
        } catch (InvoiceException $e) {
            $this->fail($invoice, $e->getMessage());
            throw $e;
        } catch (\Throwable $e) {
            $this->fail($invoice, 'Beklenmeyen hata. Yeniden deneyin.');
            throw $e;
        }

        $this->log($booking, "Fatura kesildi: $invoice->kind_text".($invoice->number ? " $invoice->number" : '').'.');
        $this->advance($invoice);

        return $invoice;
    }

    private function transmit(Invoices $invoice, Bookings $booking, ?string $carrier): void
    {
        $driver = $this->driver($invoice->driver);

        // Önceki deneme aslında ulaşmış olabilir.
        if ($invoice->tried_at && $status = $driver->status($invoice)) {
            if ($status['state'] !== 'failed') {
                $invoice->update(['state' => 'waiting', 'number' => $status['number'], 'issued_at' => $invoice->issued_at ?? now(), 'next_at' => now(), 'tries' => 0]);

                return;
            }
            $invoice->uuid = (string) Str::uuid();
            $invoice->number = null;
        }

        $data = $this->draft($booking, $carrier);
        $invoice->fill(['kind' => $data['kind'], 'data' => $data, 'total' => $data['total'], 'vat' => $data['vat'], 'tried_at' => now()])->save();
        $number = $driver->send($invoice);
        $invoice->update(['state' => 'waiting', 'number' => $number, 'issued_at' => now(), 'next_at' => now(), 'tries' => 0]);
    }

    private function fail(Invoices $invoice, string $error): void
    {
        $invoice->update(['state' => 'failed', 'error' => mb_substr($error, 0, 500), 'next_at' => null]);
    }

    /** Zamanlanmış görev ve panel sayfaları çağırır. */
    public function refreshDue(int $limit = 10): void
    {
        Invoices::whereNotNull('next_at')->where('next_at', '<=', now())->orderBy('next_at')->limit($limit)->get()->each(fn ($invoice) => $this->advance($invoice));
    }

    /** Faturanın kalan işlerini yürütür: sonucu sor, PDF'i al, müşteriye ve pazaryerine ilet. */
    public function advance(Invoices $invoice): void
    {
        Cache::lock("fatura-$invoice->id", 120)->get(function () use ($invoice) {
            $invoice->refresh();
            // Sorun sürerse aralık uzar: 1, 4, 9 dakika, en çok altı saat.
            $tries = $invoice->tries + 1;
            $invoice->update(['tries' => $tries, 'next_at' => now()->addMinutes(min(360, $tries ** 2))]);

            try {
                $done = $this->step($invoice);
            } catch (InvoiceException $e) {
                $invoice->update(['error' => mb_substr($e->getMessage(), 0, 500)]);

                return;
            }
            if ($done) {
                $invoice->update(['next_at' => null, 'tries' => 0]);
            }
        });
    }

    private function step(Invoices $invoice): bool
    {
        if ($invoice->state === 'waiting') {
            $status = $this->driver($invoice->driver)->status($invoice);
            if (! $status || $status['state'] === 'waiting') {
                return false;
            }
            if ($status['state'] === 'failed') {
                $this->fail($invoice, 'Entegratör faturayı işleyemedi: '.($status['message'] ?: 'neden bildirilmedi').'.');
                $this->log($invoice->booking, 'Fatura kesilemedi: '.$invoice->error);

                return true;
            }
            $invoice->update(['state' => 'issued', 'number' => $status['number'] ?? $invoice->number, 'error' => null]);
        }
        if ($invoice->state !== 'issued') {
            return true;
        }

        if (! $invoice->viewable && $invoice->kind !== 'external') {
            $file = self::FOLDER."/$invoice->uuid.pdf";
            Storage::disk('local')->put($file, (string) $this->driver($invoice->driver)->pdf($invoice));
            $invoice->update(['file' => $file, 'error' => null]);
        }
        if (! $invoice->viewable) {
            return true;
        }

        if (! $invoice->notified_at) {
            $invoice->update(['notified_at' => now()]);
            if (setting('invoice_mail')) {
                $this->notifier->invoiceReady($invoice);
            }
        }

        return $this->toMarketplace($invoice);
    }

    private function toMarketplace(Invoices $invoice): bool
    {
        $marketplace = $invoice->booking->marketplace;
        if (! $marketplace || $invoice->market_at) {
            return true;
        }
        // Geçersiz deneme belgesi gerçek pazaryerine gönderilmez.
        if ($invoice->is_demo && $marketplace->driver !== 'deneme') {
            $invoice->update(['market_error' => "Deneme faturası $marketplace->name'a gönderilmez."]);

            return true;
        }

        try {
            $marketplace->driver()->invoice($invoice);
        } catch (MarketplaceException $e) {
            $invoice->update(['market_error' => mb_substr($e->getMessage(), 0, 500)]);

            return $invoice->tries >= 20;
        }
        $invoice->update(['market_at' => now(), 'market_error' => null]);
        $this->log($invoice->booking, "Fatura $marketplace->name siparişine eklendi.");

        return true;
    }

    public function cancel(Invoices $invoice, ?string $actor = null): void
    {
        if (! $invoice->cancellable) {
            throw new InvoiceException('Bu fatura buradan iptal edilemez.');
        }
        try {
            $this->driver($invoice->driver)->cancel($invoice);
        } catch (InvoiceException $e) {
            $invoice->update(['error' => mb_substr('İptal edilemedi: '.$e->getMessage(), 0, 500)]);
            throw $e;
        }
        $invoice->update(['state' => 'cancelled', 'cancelled_at' => now(), 'error' => null, 'next_at' => null]);
        $this->log($invoice->booking, "Fatura iptal edildi: $invoice->number.", $actor);
    }

    /** Başka yerde kesilen faturayı siparişe ekler; dosya yoksa yalnızca listeden düşer. */
    public function attach(Bookings $booking, ?UploadedFile $file, ?string $number, string $actor): Invoices
    {
        $invoice = DB::transaction(function () use ($booking, $file, $number) {
            Bookings::whereKey($booking->id)->lockForUpdate()->first();
            $old = $booking->invoices()->where('state', '!=', 'cancelled')->first();
            if ($old && ! in_array($old->state, ['failed']) && $old->driver !== 'external') {
                throw new InvoiceException('Bu siparişin faturası zaten var.');
            }
            if ($old?->tried_at && ($status = $this->driver($old->driver)->status($old)) && $status['state'] !== 'failed') {
                throw new InvoiceException('Bu fatura entegratörde kesilmiş görünüyor. "Yeniden Dene" ile siparişe bağlayın.');
            }
            $old?->delete();

            $uuid = (string) Str::uuid();
            $path = $file?->storeAs(self::FOLDER, "$uuid.pdf", 'local');

            return Invoices::create([
                'request_id' => $booking->request_id, 'uuid' => $uuid, 'driver' => $file ? 'manual' : 'external', 'kind' => $file ? 'manual' : 'external', 'number' => $number ?: null,
                'state' => 'issued', 'file' => $path ?: null, 'total' => $booking->grand_total, 'issued_at' => now(), 'next_at' => $file ? now() : null,
            ]);
        });

        $this->log($booking, $file ? 'Fatura yüklendi'.($number ? ": $number" : '').'.' : 'Fatura dışarıda kesildi olarak işaretlendi.', $actor);
        if ($file) {
            $this->advance($invoice);
        }

        return $invoice;
    }

    public function remove(Invoices $invoice, string $actor): void
    {
        if (! $invoice->removable) {
            throw new InvoiceException('Entegratörde kesilmiş fatura silinemez.');
        }
        if ($invoice->file) {
            Storage::disk('local')->delete($invoice->file);
        }
        $invoice->delete();
        $this->log($invoice->booking, 'Fatura kaydı kaldırıldı.', $actor);
    }

    private function log(Bookings $booking, string $text, ?string $actor = null): void
    {
        $booking->events()->create(['text' => mb_substr($text, 0, 500), 'actor' => $actor]);
    }
}
