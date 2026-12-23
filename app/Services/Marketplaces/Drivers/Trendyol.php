<?php

namespace App\Services\Marketplaces\Drivers;

use App\Models\Bookings;
use App\Models\Invoices;
use App\Models\MarketplaceListings;
use App\Services\Marketplaces\MarketplaceDriver;
use App\Services\Marketplaces\RemoteClaim;
use App\Services\Marketplaces\RemoteOrder;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Storage;

/** https://developers.trendyol.com */
class Trendyol extends MarketplaceDriver
{
    private const URL = 'https://apigw.trendyol.com/integration';

    private const STATUSES = [
        'Created' => Bookings::RECEIVED,
        'Picking' => Bookings::PREPARING, 'Invoiced' => Bookings::PREPARING,
        'Shipped' => Bookings::SHIPPED, 'AtCollectionPoint' => Bookings::SHIPPED, 'UnDelivered' => Bookings::SHIPPED,
        'Delivered' => Bookings::DELIVERED,
        // Paket bölündüğünde eskisi UnPacked olur, kalan ürünler yeni paketle gelir.
        'Cancelled' => Bookings::CANCELLED, 'UnSupplied' => Bookings::CANCELLED, 'UnPacked' => Bookings::CANCELLED,
    ];

    public bool $canReject = true;

    public bool $canToggle = true;

    protected function http(PendingRequest $http): PendingRequest
    {
        return $http->withBasicAuth($this->credential('api_key'), $this->credential('api_secret'))
            ->withUserAgent($this->credential('seller_id').' - SelfIntegration');
    }

    private function seller(string $area, string $path): string
    {
        return self::URL."/$area/sellers/".rawurlencode($this->credential('seller_id'))."/$path";
    }

    public function test(): void
    {
        $this->call('GET', $this->seller('order', 'v2/orders'), ['page' => 0, 'size' => 1]);
    }

    protected function fetchCategories(): array
    {
        $leaves = [];
        $walk = function (array $nodes, string $path) use (&$walk, &$leaves) {
            foreach ($nodes as $node) {
                $name = $path === '' ? $node['name'] : "$path > ".$node['name'];
                empty($node['subCategories']) ? $leaves[$node['id']] = $name : $walk($node['subCategories'], $name);
            }
        };
        $data = $this->call('GET', self::URL.'/product/product-categories');
        $walk($data['categories'] ?? $data, '');

        return $leaves;
    }

    protected function fetchAttributes(string $category): array
    {
        $data = $this->call('GET', self::URL.'/product/categories/'.rawurlencode($category).'/attributes');

        return array_map(fn ($a) => [
            'id' => (string) $a['attribute']['id'], 'name' => $a['attribute']['name'], 'required' => (bool) ($a['required'] ?? false),
            'custom' => (bool) ($a['allowCustom'] ?? false), 'variant' => ! empty($a['varianter']) || ! empty($a['slicer']),
        ], $data['categoryAttributes'] ?? []);
    }

    protected function fetchValues(string $category, string $attribute): array
    {
        $values = [];
        for ($page = 0; $page < 10; $page++) {
            $data = $this->call('GET', self::URL.'/product/categories/'.rawurlencode($category).'/attributes/'.rawurlencode($attribute).'/values', ['page' => $page, 'size' => 1000], true);
            foreach ($data['content'] ?? [] as $value) {
                $values[$value['attributeValueId']] = $value['attributeValueName'];
            }
            if ($page + 1 >= ($data['totalPages'] ?? 0)) {
                break;
            }
        }

        return $values;
    }

    public function brand(string $name): ?string
    {
        return $this->remember('marka-'.md5($name), function () use ($name) {
            // Arama büyük küçük harfe duyarlıdır.
            foreach (array_unique([$name, mb_strtoupper(strtr($name, ['i' => 'İ'])), mb_convert_case($name, MB_CASE_TITLE)]) as $try) {
                $data = $this->call('GET', self::URL.'/product/brands/by-name', ['name' => $try]);
                foreach ($data['brands'] ?? $data as $brand) {
                    if (mb_strtolower($brand['name'] ?? '') === mb_strtolower($try)) {
                        return (string) $brand['id'];
                    }
                }
            }

            return null;
        });
    }

    public function create(array $items): string
    {
        return $this->batch($this->call('POST', $this->seller('product', 'v2/products'), ['items' => array_map(fn ($item) => [
            'barcode' => $item['barcode'],
            'title' => mb_substr($item['title'], 0, 100),
            'productMainId' => mb_substr($item['group'], 0, 40),
            'brandId' => (int) $item['brand_id'],
            'categoryId' => (int) $item['category'],
            'quantity' => $item['stock'],
            'stockCode' => $item['sku'],
            'dimensionalWeight' => (float) $this->marketplace->option('desi'),
            'description' => mb_substr($item['description'], 0, 30000),
            'listPrice' => $item['list'],
            'salePrice' => $item['price'],
            'vatRate' => $item['vat'],
            'images' => array_map(fn ($url) => ['url' => $url], array_slice($item['images'], 0, 8)),
            'attributes' => array_map(fn ($a) => ['attributeId' => (int) $a['id']]
                + ($a['value_id'] !== null ? ['attributeValueId' => (int) $a['value_id']] : ['customAttributeValue' => $a['text']]), $item['attributes']),
        ], $items)]));
    }

    public function prices(array $rows): string
    {
        return $this->batch($this->call('POST', $this->seller('inventory', 'products/price-and-inventory'), ['items' => array_map(fn ($row) => [
            'barcode' => $row['barcode'], 'quantity' => min($row['stock'], 20000), 'salePrice' => $row['price'], 'listPrice' => $row['list'],
        ], $rows)]));
    }

    public function toggle(array $keys, bool $open): string
    {
        return $this->batch($this->call('PUT', $this->seller('product', 'products/archive-state'), [
            'items' => array_map(fn ($barcode) => ['barcode' => $barcode, 'archived' => ! $open], $keys),
        ]));
    }

    private function batch(array $data): string
    {
        return (string) ($data['batchRequestId'] ?? '');
    }

    public function task(string $id): ?array
    {
        $data = $this->call('GET', $this->seller('product', 'products/batch-requests/'.rawurlencode($id)), missing: true);
        $items = $data['items'] ?? [];
        if ($data !== null && ($data['status'] ?? '') !== 'COMPLETED' && (! $items || collect($items)->contains(fn ($i) => ! in_array($i['status'] ?? '', ['SUCCESS', 'FAILED'])))) {
            return null;
        }

        $failures = [];
        foreach ($items as $item) {
            if (($item['status'] ?? '') === 'FAILED') {
                $barcode = data_get($item, 'requestItem.barcode') ?? data_get($item, 'requestItem.product.barcode');
                $failures[(string) $barcode] = implode(' ', array_filter($item['failureReasons'] ?? [], 'is_string')) ?: 'Trendyol nedenini bildirmedi.';
            }
        }

        return $failures;
    }

    public function lookup(MarketplaceListings $listing): ?array
    {
        $data = $this->call('GET', $this->seller('product', 'product/'.rawurlencode((string) $listing->barcode)), missing: true);
        if (! $data || empty($data['barcode'])) {
            return null;
        }
        $rejected = ! empty($data['rejected']) || ! empty($data['rejectReasonDetails']);

        return [
            'state' => ! empty($data['approved']) ? 'active' : ($rejected ? 'rejected' : 'pending'),
            'open' => empty($data['archived']),
            'message' => $rejected ? 'Trendyol ürünü onaylamadı, nedeni Trendyol Satıcı Paneli\'nde yazar.' : null,
        ];
    }

    public function orders(Carbon $from, Carbon $to): array
    {
        return $this->pages(fn ($page) => $this->call('GET', $this->seller('order', 'v2/orders'), [
            'startDate' => $from->getTimestampMs(), 'endDate' => $to->getTimestampMs(), 'page' => $page, 'size' => 200,
            'orderByField' => 'PackageLastModifiedDate', 'orderByDirection' => 'ASC',
        ]), fn ($p) => $this->order($p));
    }

    private function order(array $p): ?RemoteOrder
    {
        $status = self::STATUSES[$p['shipmentPackageStatus'] ?? $p['status'] ?? ''] ?? null;
        $package = (string) ($p['shipmentPackageId'] ?? $p['id'] ?? '');
        if ($status === null || $package === '') {
            return null; // Awaiting: ödeme onayı beklenen paket işlenmez
        }

        $address = fn (array $a) => [
            'name' => $a['firstName'] ?? $p['customerFirstName'] ?? '', 'surname' => $a['lastName'] ?? $p['customerLastName'] ?? '', 'phone' => $a['phone'] ?? '',
            'city' => $a['city'] ?? '', 'district' => $a['district'] ?? '', 'address' => $a['fullAddress'] ?? $a['address1'] ?? '', 'zip_no' => $a['postalCode'] ?? '',
        ];
        $invoice = $p['invoiceAddress'] ?? [];

        return new RemoteOrder(
            package: $package,
            number: (string) $p['orderNumber'],
            status: $status,
            // orderDate Türkiye saatini UTC gibi gönderir.
            placedAt: Carbon::createFromTimestampMsUTC($p['orderDate'])->shiftTimezone('Europe/Istanbul'),
            shipping: $address($p['shipmentAddress'] ?? []) + ['email' => $p['customerEmail'] ?? ''],
            billing: $address($invoice) + ['firm_name' => ($p['commercial'] ?? false) ? ($invoice['company'] ?? '') : '', 'tax_authority' => $invoice['taxOffice'] ?? '', 'tax_no' => $invoice['taxNumber'] ?? $p['taxNumber'] ?? ''],
            lines: array_map(fn ($l) => [
                'id' => (string) ($l['lineId'] ?? $l['id'] ?? ''), 'barcode' => (string) ($l['barcode'] ?? ''), 'sku' => (string) ($l['stockCode'] ?? $l['merchantSku'] ?? ''), 'name' => (string) ($l['productName'] ?? ''),
                'variant' => implode(' / ', array_filter([$l['productColor'] ?? '', $l['productSize'] ?? ''])), 'quantity' => (int) $l['quantity'], 'price' => (float) ($l['lineUnitPrice'] ?? $l['price'] ?? 0),
            ], $p['lines'] ?? []),
            carrier: (string) ($p['cargoProviderName'] ?? ''),
            trackingNo: (string) ($p['cargoTrackingNumber'] ?? ''),
            trackingUrl: (string) ($p['cargoTrackingLink'] ?? ''),
            changedAt: isset($p['lastModifiedDate']) ? Carbon::createFromTimestampMs($p['lastModifiedDate'], config('app.timezone')) : null,
        );
    }

    /** @return array sayfaların dönüştürülmüş satırları */
    private function pages(callable $fetch, callable $map): array
    {
        $rows = [];
        for ($page = 0; $page < 50; $page++) {
            $data = $fetch($page);
            foreach ($data['content'] ?? [] as $row) {
                $rows[] = $map($row);
            }
            if ($page + 1 >= ($data['totalPages'] ?? 0)) {
                break;
            }
        }

        return array_values(array_filter($rows));
    }

    public function accept(Bookings $booking): void
    {
        $this->call('PUT', $this->seller('order', 'shipment-packages/'.rawurlencode($booking->marketplace_package)), ['lines' => $this->lines($booking), 'params' => (object) [], 'status' => 'Picking']);
    }

    public function reasons(): array
    {
        return ['500' => 'Stok yok', '501' => 'Ürün kusurlu veya bozuk', '502' => 'Yanlış fiyat', '504' => 'Entegrasyon hatası', '505' => 'Toplu alım', '506' => 'Mücbir sebep'];
    }

    public function reject(Bookings $booking, string $reason): void
    {
        $this->call('PUT', $this->seller('order', 'shipment-packages/'.rawurlencode($booking->marketplace_package).'/items/unsupplied'), ['lines' => $this->lines($booking), 'reasonId' => (int) $reason]);
    }

    private function lines(Bookings $booking): array
    {
        return $booking->booking_items->map(fn ($i) => ['lineId' => (int) $i->marketplace_line, 'quantity' => $i->quantity])->values()->all();
    }

    public function invoice(Invoices $invoice): void
    {
        $fields = ['shipmentPackageId' => $invoice->booking->marketplace_package, 'invoiceDateTime' => (string) $invoice->issued_at->getTimestampMs()] + array_filter(['invoiceNumber' => $invoice->number]);

        // 409: bu pakete fatura daha önce yüklenmiş.
        $this->request(fn ($http) => $http->attach('file', Storage::disk('local')->get($invoice->file), $invoice->file_name, ['Content-Type' => 'application/pdf'])
            ->post(self::URL.'/sellers/'.rawurlencode($this->credential('seller_id')).'/seller-invoice-file', $fields), [409]);
    }

    public function claims(Carbon $from): array
    {
        return $this->pages(fn ($page) => $this->call('GET', $this->seller('order', 'claims'), [
            'startDate' => $from->getTimestampMs(), 'endDate' => now()->getTimestampMs(), 'page' => $page, 'size' => 200,
        ]), fn ($c) => $this->claim($c));
    }

    private function claim(array $c): ?RemoteClaim
    {
        $items = $statuses = [];
        $reason = $note = '';
        foreach ($c['items'] ?? [] as $row) {
            foreach ($row['claimItems'] ?? [] as $item) {
                $items[] = ['id' => (string) $item['id'], 'line' => (string) data_get($row, 'orderLine.id', data_get($item, 'orderLineItemId')), 'barcode' => (string) data_get($row, 'orderLine.barcode')];
                $statuses[] = data_get($item, 'claimItemStatus.name');
                $reason = $reason ?: (string) data_get($item, 'customerClaimItemReason.name');
                $note = $note ?: (string) data_get($item, 'customerNote', data_get($item, 'note'));
            }
        }
        if (! $items) {
            return null;
        }

        $has = fn (string ...$names) => (bool) array_intersect($statuses, $names);
        $status = match (true) {
            $has('WaitingInAction') => 'waiting',
            $has('Created', 'WaitingFraudCheck', 'InAnalysis', 'Unresolved') => 'approved',
            $has('Accepted') => 'completed',
            default => 'rejected',
        };

        return new RemoteClaim((string) ($c['claimId'] ?? $c['id']), (string) ($c['orderNumber'] ?? ''), $status, $reason, $note, $items);
    }

    public function approveClaim(string $claim, array $items): void
    {
        $this->call('PUT', $this->seller('order', 'claims/'.rawurlencode($claim).'/items/approve'), ['claimLineItemIdList' => $items, 'params' => (object) []]);
    }
}
