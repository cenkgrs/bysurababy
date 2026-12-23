<?php

namespace App\Services\Marketplaces\Drivers;

use App\Models\Bookings;
use App\Models\Invoices;
use App\Models\MarketplaceListings;
use App\Services\Marketplaces\MarketplaceDriver;
use App\Services\Marketplaces\MarketplaceException;
use App\Services\Marketplaces\RemoteClaim;
use App\Services\Marketplaces\RemoteOrder;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;

/** Satıcı hesabı olmadan bütün akışı denemek için: pazaryerinin tuttuğu bilgiler bir dosyadadır, hiçbir yere bağlanılmaz. */
class Demo extends MarketplaceDriver
{
    private const APPROVAL_SECONDS = 20;

    /** Hazırlanmaya başlayan sipariş bu kadar saniye sonra kargoya verilir, teslim edilir. */
    private const SHIP_AFTER = 60;

    private const DELIVER_AFTER = 180;

    private const CATEGORIES = [
        '101' => 'Giyim > Üst Giyim > Tişört', '102' => 'Giyim > Üst Giyim > Sweatshirt', '103' => 'Giyim > Alt Giyim > Pantolon', '104' => 'Giyim > Elbise', '105' => 'Giyim > Dış Giyim > Ceket',
        '201' => 'Ayakkabı > Spor Ayakkabı', '202' => 'Ayakkabı > Günlük Ayakkabı', '301' => 'Aksesuar > Çanta', '302' => 'Aksesuar > Şapka', '303' => 'Aksesuar > Diğer Aksesuar', '401' => 'Ev ve Yaşam > Dekorasyon', '501' => 'Diğer > Genel',
    ];

    public bool $remoteImages = false;

    public int $approvalInterval = 5;

    public bool $canReject = true;

    public bool $canToggle = true;

    protected function http(PendingRequest $http): PendingRequest
    {
        return $http;
    }

    public function test(): void {}

    protected function fetchCategories(): array
    {
        return self::CATEGORIES;
    }

    protected function fetchAttributes(string $category): array
    {
        return [
            ['id' => '1', 'name' => 'Renk', 'required' => true, 'custom' => true, 'variant' => true],
            ['id' => '2', 'name' => $category[0] === '2' ? 'Numara' : 'Beden', 'required' => false, 'custom' => true, 'variant' => true],
            ['id' => '3', 'name' => 'Cinsiyet', 'required' => true, 'custom' => false, 'variant' => false],
            ['id' => '4', 'name' => 'Menşei', 'required' => false, 'custom' => false, 'variant' => false],
        ];
    }

    protected function fetchValues(string $category, string $attribute): array
    {
        return match ($attribute) {
            '3' => ['31' => 'Kadın', '32' => 'Erkek', '33' => 'Unisex'],
            '4' => ['41' => 'TR', '42' => 'Diğer'],
            default => [],
        };
    }

    public function create(array $items): string
    {
        $this->change(function (array &$data) use ($items) {
            foreach ($items as $item) {
                $data['products'][$item['barcode']] = ['at' => time(), 'open' => true, 'stock' => $item['stock'], 'price' => $item['price']];
            }
        });

        return 'deneme';
    }

    public function prices(array $rows): string
    {
        $this->change(function (array &$data) use ($rows) {
            foreach ($rows as $row) {
                $data['products'][$row['barcode']] = array_replace($data['products'][$row['barcode']] ?? ['at' => 0, 'open' => true], ['stock' => $row['stock'], 'price' => $row['price']]);
            }
        });

        return 'deneme';
    }

    public function toggle(array $keys, bool $open): string
    {
        $this->change(function (array &$data) use ($keys, $open) {
            foreach ($keys as $barcode) {
                $data['products'][$barcode]['open'] = $open;
            }
        });

        return 'deneme';
    }

    public function task(string $id): ?array
    {
        return [];
    }

    public function lookup(MarketplaceListings $listing): ?array
    {
        $product = $this->read()['products'][$listing->barcode] ?? null;

        return $product ? ['state' => time() - $product['at'] >= self::APPROVAL_SECONDS ? 'active' : 'pending', 'open' => $product['open'], 'message' => null] : null;
    }

    /** Pazaryerinden alışveriş yapan örnek bir müşteri. */
    public function placeOrder(): string
    {
        return $this->change(function (array &$data) {
            $listing = MarketplaceListings::with('product')->where('marketplace_id', $this->marketplace->id)->where('state', 'active')->get()
                ->filter(fn ($l) => $l->product && ($data['products'][$l->barcode]['open'] ?? false) && ($data['products'][$l->barcode]['stock'] ?? 0) > 0)->shuffle()->first();
            if (! $listing) {
                throw new MarketplaceException('Satışta ve stokta ürün yok. Önce Ürünler sekmesinden ürün gönderin, 20 saniye içinde onaylanır.');
            }

            $data['products'][$listing->barcode]['stock']--;
            $number = '9'.random_int(100000000, 999999999);
            $data['orders'][$number] = [
                'at' => time(), 'accepted' => null, 'cancelled' => false,
                'line' => ['id' => $number.'1', 'barcode' => $listing->barcode, 'sku' => $listing->sku, 'name' => $listing->product->name, 'variant' => $listing->product->variant_text, 'quantity' => 1, 'price' => (float) $data['products'][$listing->barcode]['price']],
            ];

            return $number;
        });
    }

    public function placeClaim(): string
    {
        return $this->change(function (array &$data) {
            foreach (array_reverse($data['orders'] ?? [], true) as $number => $order) {
                if ($this->status($order) === Bookings::DELIVERED && ! isset($data['claims'][$number])) {
                    $data['claims'][$number] = ['at' => time(), 'approved' => false];

                    return (string) $number;
                }
            }

            throw new MarketplaceException('İade için teslim edilmiş bir deneme siparişi gerekir. Siparişi "Hazırlanıyor" yaptıktan üç dakika sonra teslim edilir.');
        });
    }

    private function status(array $order): int
    {
        if ($order['cancelled']) {
            return Bookings::CANCELLED;
        }
        $passed = $order['accepted'] ? time() - $order['accepted'] : null;

        return match (true) {
            $passed === null => Bookings::RECEIVED,
            $passed >= self::DELIVER_AFTER => Bookings::DELIVERED,
            $passed >= self::SHIP_AFTER => Bookings::SHIPPED,
            default => Bookings::PREPARING,
        };
    }

    public function orders(Carbon $from, Carbon $to): array
    {
        $address = ['name' => 'Deneme', 'surname' => 'Müşteri', 'phone' => '05550000000', 'city' => 'İstanbul', 'district' => 'Kadıköy', 'address' => 'Örnek Mah. Deneme Sok. No: 1', 'zip_no' => '34700'];
        $orders = [];
        foreach ($this->read()['orders'] ?? [] as $number => $order) {
            $status = $this->status($order);
            $orders[] = new RemoteOrder((string) $number, (string) $number, $status, Carbon::createFromTimestamp($order['at'], config('app.timezone')), $address + ['email' => ''],
                $address + ['firm_name' => '', 'tax_authority' => '', 'tax_no' => ''], [$order['line']],
                'Deneme Kargo', in_array($status, [Bookings::SHIPPED, Bookings::DELIVERED]) ? '73'.$number : '');
        }

        return $orders;
    }

    public function accept(Bookings $booking): void
    {
        $this->change(function (array &$data) use ($booking) {
            $data['orders'][$booking->marketplace_package]['accepted'] = time();
        });
    }

    public function reasons(): array
    {
        return ['1' => 'Stok yok', '2' => 'Ürün kusurlu veya bozuk', '3' => 'Yanlış fiyat'];
    }

    public function reject(Bookings $booking, string $reason): void
    {
        $this->change(function (array &$data) use ($booking) {
            $data['orders'][$booking->marketplace_package]['cancelled'] = true;
        });
    }

    public function invoice(Invoices $invoice): void
    {
        $this->change(function (array &$data) use ($invoice) {
            $data['orders'][$invoice->booking->marketplace_package]['invoice'] = $invoice->number;
        });
    }

    public function claims(Carbon $from): array
    {
        $data = $this->read();
        $claims = [];
        foreach ($data['claims'] ?? [] as $number => $claim) {
            $line = $data['orders'][$number]['line'];
            $claims[] = new RemoteClaim("I$number", (string) $number, $claim['approved'] ? 'completed' : 'waiting', 'Beden olmadı', 'Örnek iade talebi', [['id' => "I{$number}1", 'line' => $line['id'], 'barcode' => $line['barcode']]]);
        }

        return $claims;
    }

    public function approveClaim(string $claim, array $items): void
    {
        $this->change(function (array &$data) use ($claim) {
            $data['claims'][substr($claim, 1)]['approved'] = true;
        });
    }

    private function file(): string
    {
        return storage_path('app/private/deneme-pazaryeri'.(app()->runningUnitTests() ? '-test' : '').'.json');
    }

    public function reset(): void
    {
        @unlink($this->file());
    }

    private function read(): array
    {
        return is_file($this->file()) ? json_decode((string) file_get_contents($this->file()), true) ?? [] : [];
    }

    /** Eş zamanlı istekler birbirinin yazdığını ezmesin diye dosya kilitlenir. */
    private function change(callable $change): mixed
    {
        $handle = fopen($this->file(), 'c+');
        flock($handle, LOCK_EX);
        try {
            $data = json_decode((string) stream_get_contents($handle), true) ?? [];
            $result = $change($data);
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($data, JSON_UNESCAPED_UNICODE));

            return $result;
        } finally {
            fclose($handle);
        }
    }
}
