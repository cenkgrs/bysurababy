<?php

namespace App\Services\Marketplaces\Drivers;

use App\Models\Bookings;
use App\Models\Invoices;
use App\Models\MarketplaceListings;
use App\Services\Marketplaces\MarketplaceDriver;
use App\Services\Marketplaces\MarketplaceException;
use App\Services\Marketplaces\RemoteOrder;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Str;

/** https://developer.n11.com. İade ve satıcı iptali eski SOAP servisindedir, buradan yapılmaz. */
class N11 extends MarketplaceDriver
{
    private const URL = 'https://api.n11.com';

    private const STATUSES = [
        'Created' => Bookings::RECEIVED, 'Picking' => Bookings::PREPARING, 'Shipped' => Bookings::SHIPPED, 'Delivered' => Bookings::DELIVERED,
        'Cancelled' => Bookings::CANCELLED, 'Unpacked' => Bookings::CANCELLED, 'UnSupplied' => Bookings::CANCELLED,
    ];

    private const STATES = [
        'Active' => 'active', 'InCatalogApproval' => 'pending', 'InApproval' => 'pending',
        'CatalogRejected' => 'rejected', 'Prohibited' => 'rejected', 'Suspended' => 'active', 'Unlisted' => 'active',
    ];

    public string $key = 'sku';

    protected function http(PendingRequest $http): PendingRequest
    {
        return $http->withHeaders(['appkey' => $this->credential('app_key'), 'appsecret' => $this->credential('app_secret')]);
    }

    public function test(): void
    {
        $this->call('GET', self::URL.'/ms/product-query', ['page' => 0, 'size' => 1]);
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
        $walk($this->call('GET', self::URL.'/cdn/categories')['categories'] ?? [], '');

        return $leaves;
    }

    /** Değerler özelliklerle birlikte gelir. */
    private function category(string $category): array
    {
        return $this->remember("kategori-$category", fn () => $this->call('GET', self::URL.'/cdn/category/'.rawurlencode($category).'/attribute')['categoryAttributes'] ?? []);
    }

    protected function fetchAttributes(string $category): array
    {
        return array_map(fn ($a) => [
            'id' => (string) $a['attributeId'], 'name' => $a['attributeName'], 'required' => (bool) ($a['isMandatory'] ?? false),
            'custom' => (bool) ($a['isCustomValue'] ?? false), 'variant' => ! empty($a['isVariant']) || ! empty($a['isSlicer']),
        ], $this->category($category));
    }

    protected function fetchValues(string $category, string $attribute): array
    {
        $found = collect($this->category($category))->first(fn ($a) => (string) $a['attributeId'] === $attribute);

        return array_column($found['attributeValues'] ?? [], 'value', 'id');
    }

    public function create(array $items): string
    {
        $template = trim((string) $this->marketplace->option('shipment_template'));
        if ($template === '') {
            throw new MarketplaceException('N11 teslimat şablonunun adını Bağlantı sayfasına yazın.');
        }

        return $this->queue('product-create', array_map(fn ($item) => array_filter([
            'title' => mb_substr($item['title'], 0, 65),
            'description' => $item['description'],
            'categoryId' => (int) $item['category'],
            'currencyType' => 'TL',
            'productMainId' => $item['group'],
            'preparingDay' => (int) $this->marketplace->option('preparing_day'),
            'shipmentTemplate' => $template,
            'stockCode' => $item['sku'],
            'barcode' => $item['barcode'],
            'quantity' => $item['stock'],
            'images' => array_map(fn ($url, $i) => ['url' => $url, 'order' => $i + 1], $item['images'], array_keys($item['images'])),
            'attributes' => array_map(fn ($a) => ['id' => (int) $a['id'], 'valueId' => $a['value_id'] === null ? null : (int) $a['value_id'], 'customValue' => $a['value_id'] === null ? $a['text'] : null], $item['attributes']),
            'salePrice' => $item['price'],
            'listPrice' => $item['list'],
            'vatRate' => $item['vat'],
        ], fn ($value) => $value !== null && $value !== ''), $items));
    }

    public function prices(array $rows): string
    {
        return $this->queue('price-stock-update', array_map(fn ($row) => [
            'stockCode' => $row['sku'], 'listPrice' => $row['list'], 'salePrice' => $row['price'], 'quantity' => $row['stock'], 'currencyType' => 'TL',
        ], $rows));
    }

    private function queue(string $task, array $skus): string
    {
        $data = $this->call('POST', self::URL."/ms/product/tasks/$task", ['payload' => ['integrator' => 'SelfIntegration', 'skus' => $skus]]);
        if (($data['status'] ?? '') === 'REJECT') {
            throw new MarketplaceException('N11 isteği reddetti: '.$this->reason($data['reasons'] ?? null));
        }

        return (string) ($data['id'] ?? '');
    }

    private function reason(mixed $reasons): string
    {
        return implode(' ', array_filter((array) $reasons, 'is_string')) ?: 'neden bildirilmedi';
    }

    public function task(string $id): ?array
    {
        $failures = [];
        for ($page = 0; $page < 20; $page++) {
            $data = $this->call('POST', self::URL.'/ms/product/task-details/page-query', ['taskId' => (int) $id, 'pageable' => ['page' => $page, 'size' => 1000]]);
            if (($data['status'] ?? '') === 'IN_QUEUE') {
                return null;
            }
            foreach (data_get($data, 'skus.content', []) as $item) {
                if (($item['status'] ?? '') === 'FAIL') {
                    $failures[(string) $item['itemCode']] = $this->reason($item['reasons'] ?? null);
                }
            }
            if ($page + 1 >= (int) data_get($data, 'skus.totalPages', 1)) {
                break;
            }
        }

        return $failures;
    }

    public function lookup(MarketplaceListings $listing): ?array
    {
        $rows = $this->call('GET', self::URL.'/ms/product-query', ['page' => 0, 'size' => 20, 'stockCode' => $listing->sku])['content'] ?? [];
        $row = collect($rows)->first(fn ($r) => (string) ($r['stockCode'] ?? '') === $listing->sku);
        if (! $row) {
            return null;
        }
        $state = self::STATES[$row['status'] ?? ''] ?? 'pending';

        return ['state' => $state, 'open' => true, 'message' => $state === 'rejected' ? 'N11 reddetti: '.$this->reason(data_get($row, 'rejectInfo.reasons', $row['rejectInfo'] ?? null)) : null];
    }

    public function orders(Carbon $from, Carbon $to): array
    {
        $orders = [];
        foreach (array_keys(self::STATUSES) as $status) {
            for ($page = 0; $page < 50; $page++) {
                $data = $this->call('GET', self::URL.'/rest/delivery/v1/shipmentPackages', [
                    // Saatler Türkiye saatine göre kaydırılmış olabilir; sonraki üç saat de istenir.
                    'startDate' => $from->getTimestampMs(), 'endDate' => $to->copy()->addHours(3)->getTimestampMs(), 'status' => $status, 'page' => $page, 'size' => 100,
                ]);
                foreach ($data['content'] ?? [] as $package) {
                    $orders[] = $this->order($package, $status);
                }
                if ($page + 1 >= ($data['totalPages'] ?? 0)) {
                    break;
                }
            }
        }

        return $orders;
    }

    private function order(array $p, string $status): RemoteOrder
    {
        $address = function (array $a) use ($p) {
            [$name, $surname] = $this->splitName($a['fullName'] ?? $p['customerfullName'] ?? '');

            return ['name' => $name, 'surname' => $surname, 'phone' => $a['gsm'] ?? '', 'city' => $a['city'] ?? '', 'district' => $a['district'] ?? '',
                'address' => trim(($a['neighborhood'] ?? '').' '.($a['address'] ?? '')), 'zip_no' => $a['postalCode'] ?? ''];
        };
        $invoice = $p['billingAddress'] ?? [];
        $times = array_filter(array_column($p['packageHistories'] ?? [], 'createdDate'), 'is_numeric');
        $placed = $times ? min($times) : ($p['lastModifiedDate'] ?? now()->getTimestampMs());

        return new RemoteOrder(
            package: (string) $p['id'],
            number: (string) $p['orderNumber'],
            status: self::STATUSES[$status],
            placedAt: Carbon::createFromTimestampMs($placed, config('app.timezone'))->min(now()),
            shipping: $address($p['shippingAddress'] ?? []) + ['email' => $p['customerEmail'] ?? ''],
            billing: $address($invoice) + ['firm_name' => (int) ($invoice['invoiceType'] ?? 1) === 2 ? ($invoice['fullName'] ?? '') : '', 'tax_authority' => $invoice['taxHouse'] ?? '', 'tax_no' => $invoice['taxId'] ?? ''],
            lines: array_map(fn ($l) => [
                'id' => (string) $l['orderLineId'], 'barcode' => (string) ($l['barcode'] ?? ''), 'sku' => (string) ($l['stockCode'] ?? ''), 'name' => (string) ($l['productName'] ?? ''),
                'variant' => implode(' / ', array_filter(array_column($l['variantAttributes'] ?? [], 'value'), 'is_string')), 'quantity' => (int) $l['quantity'],
                'price' => ! empty($l['sellerInvoiceAmount']) ? round($l['sellerInvoiceAmount'] / max(1, $l['quantity']), 2) : (float) ($l['price'] ?? 0),
            ], $p['lines'] ?? []),
            carrier: (string) ($p['cargoProviderName'] ?? ''),
            trackingNo: (string) ($p['cargoTrackingNumber'] ?? ''),
            trackingUrl: (string) ($p['cargoTrackingLink'] ?? ''),
        );
    }

    public function accept(Bookings $booking): void
    {
        $this->call('PUT', self::URL.'/rest/order/v1/update', ['lines' => $booking->booking_items->map(fn ($i) => ['lineId' => (int) $i->marketplace_line])->values()->all(), 'status' => 'Picking']);
    }

    /** Eski SOAP servisi dosya değil bağlantı alır; N11 faturayı siteden okuduğu için site https ile yayında olmalıdır. */
    public function invoice(Invoices $invoice): void
    {
        $url = $invoice->public_url;
        if (! str_starts_with($url, 'https://')) {
            throw new MarketplaceException('N11 faturayı siteden aldığı için sitenin https ile yayında olması gerekir.');
        }

        $x = fn (string $value) => htmlspecialchars($value, ENT_XML1);
        $body = '<?xml version="1.0" encoding="UTF-8"?><soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:sch="http://www.n11.com/ws/schemas"><soapenv:Body><sch:SaveLinkSellerInvoiceRequest>'
            .'<auth><appKey>'.$x($this->credential('app_key')).'</appKey><appSecret>'.$x($this->credential('app_secret')).'</appSecret></auth>'
            .'<url>'.$x($url).'</url><orderNumber>'.$x((string) $invoice->booking->marketplace_order).'</orderNumber>'
            .'</sch:SaveLinkSellerInvoiceRequest></soapenv:Body></soapenv:Envelope>';
        $answer = $this->request(fn ($http) => $http->withBody($body, 'text/xml; charset=UTF-8')->post(self::URL.'/ws/sellerInvoiceService/'))->body();

        if (! preg_match('#<(?:\w+:)?status>\s*success\s*</#i', $answer)) {
            preg_match('#<(?:\w+:)?(?:errorMessage|faultstring)[^>]*>([^<]+)</#i', $answer, $error);
            throw new MarketplaceException('N11 faturayı kabul etmedi: '.Str::limit(html_entity_decode($error[1] ?? 'neden bildirilmedi', ENT_XML1), 250));
        }
    }
}
