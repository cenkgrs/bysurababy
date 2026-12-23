<?php

namespace App\Services\Invoices\Drivers;

use App\Models\Invoices;
use App\Services\Invoices\InvoiceDriver;
use App\Services\Invoices\InvoiceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** https://developer.nilvera.com */
class Nilvera implements InvoiceDriver
{
    private const URLS = ['live' => 'https://api.nilvera.com', 'test' => 'https://apitest.nilvera.com'];

    /** e-Arşiv ve e-Fatura aynı işleri farklı adreslerde yapar. */
    private const PATHS = [
        'earchive' => ['send' => '/earchive/Send/Model', 'invoice' => '/earchive/Invoices/', 'series' => '/earchive/Series'],
        'einvoice' => ['send' => '/einvoice/Send/Model', 'invoice' => '/einvoice/Sale/', 'series' => '/einvoice/Series'],
    ];

    /** Ödeme yöntemlerinin faturadaki karşılığı. */
    private const PAYMENTS = ['iyzico' => 'KREDIKARTI/BANKAKARTI', 'bank' => 'EFT/HAVALE', 'cod' => 'KAPIDAODEME', 'marketplace' => 'ODEMEARACISI'];

    public function company(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget($this->key('sirket'));
        }

        return Cache::remember($this->key('sirket'), now()->addDay(), function () {
            $c = $this->call('GET', '/general/Company');
            if (empty($c['TaxNumber'])) {
                throw new InvoiceException('Nilvera hesabında firma bilgisi bulunamadı.');
            }

            return ['name' => (string) ($c['Name'] ?? ''), 'tax_no' => (string) $c['TaxNumber'], 'tax_office' => (string) ($c['TaxOffice'] ?? ''),
                'address' => trim(($c['Address'] ?? '').' '.($c['District'] ?? '').' / '.($c['City'] ?? ''), ' /')];
        });
    }

    public function taxpayer(string $taxNo): ?string
    {
        $rows = $this->call('GET', '/general/GlobalCompany/Check/TaxNumber/'.rawurlencode($taxNo), ['globalUserType' => 'Invoice'], true) ?? [];
        if (! $rows) {
            return null;
        }

        // Etiket yanıtın Name alanında gelir; birden çok kutusu olan alıcıda varsayılan seçilir.
        $aliases = collect($rows)->pluck('Name')->filter(fn ($name) => is_string($name) && str_starts_with($name, 'urn:mail:'));

        return $aliases->first(fn ($alias) => str_contains($alias, 'defaultpk')) ?? $aliases->first()
            ?? throw new InvoiceException('Alıcı e-Fatura kullanıyor ama posta kutusu etiketi okunamadı. Bu faturayı Nilvera Portal\'dan kesin.');
    }

    public function send(Invoices $invoice): ?string
    {
        $data = $invoice->data;
        $model = [
            'InvoiceInfo' => $this->info($invoice),
            'CompanyInfo' => null, // Nilvera hesabındaki firma bilgileri
            'CustomerInfo' => array_filter([
                'TaxNumber' => $data['buyer']['tax_no'], 'Name' => $data['buyer']['name'], 'TaxOffice' => $data['buyer']['tax_office'], 'Address' => $data['buyer']['address'],
                'District' => $data['buyer']['district'], 'City' => $data['buyer']['city'], 'Country' => 'Türkiye', 'PostalCode' => $data['buyer']['zip_no'],
                'Phone' => $data['buyer']['phone'], 'Mail' => $data['buyer']['email'],
            ], fn ($v) => $v !== ''),
            'InvoiceLines' => array_map(fn ($line, $i) => [
                'Index' => (string) ($i + 1), 'SellerCode' => $line['code'], 'Name' => $line['name'], 'Quantity' => $line['quantity'], 'UnitType' => 'C62',
                'Price' => round($line['net'] / $line['quantity'], 8), 'AllowanceTotal' => 0, 'KDVPercent' => $line['vat_rate'], 'KDVTotal' => $line['vat'],
            ], $data['lines'], array_keys($data['lines'])),
            'Notes' => $data['notes'],
        ];

        $body = $invoice->kind === 'einvoice' ? ['EInvoice' => $model, 'CustomerAlias' => $data['alias']] : ['ArchiveInvoice' => $model];
        $sent = $this->call('POST', self::PATHS[$invoice->kind]['send'], $body, duplicate: true);

        // Bu ETTN daha önce ulaşmış: önceki denemenin yanıtı bize gelmemiştir.
        return $sent === null ? $this->number($invoice) : ($sent['InvoiceNumber'] ?? null);
    }

    private function info(Invoices $invoice): array
    {
        $data = $invoice->data;
        $info = [
            'UUID' => $invoice->uuid,
            'InvoiceType' => 'SATIS',
            'InvoiceSerieOrNumber' => $this->series($invoice->kind),
            'IssueDate' => $data['issued_at'],
            'CurrencyCode' => 'TRY',
            'OrderReference' => ['IssueDate' => $data['order_date'], 'Value' => $data['order_no']],
            'LineExtensionAmount' => $data['net'], 'KdvTotal' => $data['vat'], 'PayableAmount' => $data['total'],
        ];
        foreach (collect($data['lines'])->groupBy('vat_rate') as $rate => $lines) {
            $info["GeneralKDV{$rate}Total"] = round($lines->sum('vat'), 2);
        }
        if ($invoice->kind === 'einvoice') {
            return $info + ['InvoiceProfile' => 'TEMELFATURA'];
        }

        $method = self::PAYMENTS[$data['internet']['method']] ?? 'DIGER';

        return $info + [
            'ISDespatch' => true,
            'SalesPlatform' => 'INTERNET',
            'SendType' => 'ELEKTRONIK',
            'InternetInfo' => array_filter([
                'WebSite' => $data['internet']['site'],
                'PaymentMethod' => $method,
                'PaymentMethodName' => $method === 'DIGER' ? $data['internet']['method_name'] : '',
                'PaymentAgentName' => $data['internet']['agent'],
                'PaymentDate' => $data['internet']['paid_at'],
                'TransporterName' => $data['transporter']['name'],
                'TransporterRegisterNumber' => $data['transporter']['tax_no'],
                'TransportDate' => $data['transporter']['date'],
            ], fn ($v) => $v !== ''),
        ];
    }

    /** Panelde seri yazılmamışsa hesabın varsayılan serisi kullanılır. */
    private function series(string $kind): string
    {
        if ($series = mb_strtoupper(trim((string) setting($kind === 'einvoice' ? 'nilvera_einvoice_series' : 'nilvera_earchive_series')))) {
            return $series;
        }

        return Cache::remember($this->key("seri-$kind"), now()->addHour(), function () use ($kind) {
            $rows = collect($this->call('GET', self::PATHS[$kind]['series'], ['IsActive' => 'true'])['Content'] ?? []);

            return $rows->firstWhere('IsDefault', true)['Name'] ?? $rows->first()['Name']
                ?? throw new InvoiceException('Nilvera hesabında tanımlı fatura serisi yok. Portal\'dan seri açın veya Ayarlar > Fatura\'ya yazın.');
        });
    }

    public function status(Invoices $invoice): ?array
    {
        $data = $this->call('GET', $this->path($invoice).'/Status', missing: true);
        if ($data === null) {
            return null;
        }

        $code = mb_strtolower((string) ($invoice->kind === 'einvoice' ? data_get($data, 'InvoiceStatus.Code') : ($data['StatusCode'] ?? '')));
        $state = match ($code) {
            'succeed' => 'issued',
            'error' => 'failed',
            default => 'waiting',
        };
        $message = data_get($data, 'InvoiceStatus.DetailDescription') ?: data_get($data, 'InvoiceStatus.Description') ?: ($data['StatusDetail'] ?? null);

        return ['state' => $state, 'message' => is_string($message) ? $message : null, 'number' => $invoice->number ?? $this->number($invoice)];
    }

    private function number(Invoices $invoice): ?string
    {
        return $this->call('GET', $this->path($invoice).'/Details', missing: true)['InvoiceNumber'] ?? null;
    }

    public function pdf(Invoices $invoice): ?string
    {
        $body = $this->request('GET', $this->path($invoice).'/pdf')->body();

        // Dosya doğrudan veya JSON metni içinde base64 olarak gelebilir.
        if (! str_starts_with($body, '%PDF')) {
            $body = (string) base64_decode(trim($body, "\" \r\n"), true);
        }
        if (! str_starts_with($body, '%PDF')) {
            throw new InvoiceException('Faturanın PDF dosyası henüz hazır değil.');
        }

        return $body;
    }

    public function cancel(Invoices $invoice): void
    {
        if ($invoice->kind !== 'earchive') {
            throw new InvoiceException('e-Fatura buradan iptal edilemez.');
        }
        $this->call('PUT', $this->path($invoice).'/Cancel');
    }

    private function path(Invoices $invoice): string
    {
        return self::PATHS[$invoice->kind]['invoice'].$invoice->uuid;
    }

    private function key(string $name): string
    {
        return 'nilvera-'.$name.'-'.md5(setting('nilvera_mode').setting('nilvera_api_key'));
    }

    /**
     * @param  bool  $missing  404 hata değil, "yok" demektir
     * @param  bool  $duplicate  "bu ETTN kayıtlı" hata sayılmaz
     */
    private function call(string $method, string $path, array $data = [], bool $missing = false, bool $duplicate = false): ?array
    {
        $response = $this->request($method, $path, $data, array_filter([$missing ? 404 : 0, $duplicate ? 409 : 0]));

        return in_array($response->status(), [404, 409]) ? null : (array) $response->json();
    }

    private function request(string $method, string $path, array $data = [], array $allowed = []): Response
    {
        try {
            $http = Http::timeout(30)->connectTimeout(8)->withoutRedirecting()->acceptJson()->withToken((string) setting('nilvera_api_key'));
            $url = (self::URLS[setting('nilvera_mode')] ?? self::URLS['live']).$path;
            $response = $method === 'GET' ? $http->get($url, $data ?: null) : $http->send($method, $url, $data ? ['json' => $data] : []);
        } catch (ConnectionException) {
            throw new InvoiceException('Nilvera\'ya ulaşılamadı.');
        }

        if ($response->successful() || in_array($response->status(), $allowed)) {
            return $response;
        }

        throw new InvoiceException(match ($response->status()) {
            401, 403 => 'Nilvera API anahtarını kabul etmedi. Anahtarı ve çalışma modunu kontrol edin.',
            429 => 'Nilvera kısa sürede çok fazla istek aldı, birazdan yeniden deneyin.',
            502, 503, 504 => 'Nilvera şu anda yanıt vermiyor, birazdan yeniden deneyin.',
            default => 'Nilvera isteği reddetti: '.$this->error($response),
        });
    }

    private function error(Response $response): string
    {
        $text = collect((array) data_get($response->json(), 'Errors'))->map(fn ($e) => trim(($e['Description'] ?? '').' '.($e['Detail'] ?? '')))->filter()->implode(' ')
            ?: (string) data_get($response->json(), 'Message');

        return Str::limit($text ?: 'HTTP '.$response->status(), 350);
    }
}
