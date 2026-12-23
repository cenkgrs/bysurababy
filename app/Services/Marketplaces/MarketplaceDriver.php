<?php

namespace App\Services\Marketplaces;

use App\Models\Bookings;
use App\Models\Invoices;
use App\Models\MarketplaceListings;
use App\Models\Marketplaces;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Pazaryerinin kendi diliyle konuşan katman. Bütün yöntemler sorun olduğunda MarketplaceException atar. */
abstract class MarketplaceDriver
{
    /** İlanın pazaryerindeki anahtarı: barcode veya sku. */
    public string $key = 'barcode';

    /** Görselleri kendi indirdiği için sitenin internette olması gerekir. */
    public bool $remoteImages = true;

    /** Onay durumu en sık bu aralıkla (saniye) sorulur. */
    public int $approvalInterval = 900;

    public bool $canReject = false;

    /** Pazaryeri ilanı ayrıca kapatıp açabiliyor mu? Değilse kapatma stok 0 ile yapılır. */
    public bool $canToggle = false;

    /** Sipariş listesi tek istekte en çok bu kadar gün sorulur. */
    public int $orderDays = 13;

    protected array $credentials;

    public function __construct(protected Marketplaces $marketplace)
    {
        $this->credentials = $marketplace->secrets;
    }

    /** Bilgiler çalışıyor mu? */
    abstract public function test(): void;

    /** @return array<string,string> Ürün eklenebilen kategoriler: kimlik => "Giyim > Tişört" */
    abstract protected function fetchCategories(): array;

    /** @return array<int,array{id:string,name:string,required:bool,custom:bool,variant:bool}> */
    abstract protected function fetchAttributes(string $category): array;

    /** @return array<string,string> kimlik => değer */
    abstract protected function fetchValues(string $category, string $attribute): array;

    /** Marka kimliğiyle çalışan pazaryerinde markayı bulur. */
    public function brand(string $name): ?string
    {
        return null;
    }

    /** @param array<int,array> $items ListingBuilder çıktısı. @return string iş numarası */
    abstract public function create(array $items): string;

    /** @param array<int,array{sku:string,barcode:?string,stock:int,price:float,list:float}> $rows */
    abstract public function prices(array $rows): string;

    /** @param string[] $keys */
    public function toggle(array $keys, bool $open): string
    {
        throw new MarketplaceException('Bu pazaryerinde ilan kapatma desteklenmiyor.');
    }

    /**
     * İşin sonucunu sorar.
     *
     * @return array<string,string>|null başarısız ilanlar (anahtar => neden); iş sürüyorsa null
     */
    abstract public function task(string $id): ?array;

    /** @return array{state:string,open:bool,message:?string}|null pazaryerinde yoksa null */
    abstract public function lookup(MarketplaceListings $listing): ?array;

    /** @return RemoteOrder[] verilen aralıkta değişen paketler */
    abstract public function orders(Carbon $from, Carbon $to): array;

    /** Siparişin hazırlandığını bildirir. */
    abstract public function accept(Bookings $booking): void;

    /** @return array<string,string> satıcı iptal nedenleri */
    public function reasons(): array
    {
        return [];
    }

    public function reject(Bookings $booking, string $reason): void
    {
        throw new MarketplaceException('Bu sipariş buradan iptal edilemez, pazaryerinin panelinden iptal edin.');
    }

    /** @return RemoteClaim[] */
    public function claims(Carbon $from): array
    {
        return [];
    }

    /** @param string[] $items */
    public function approveClaim(string $claim, array $items): void
    {
        throw new MarketplaceException('Bu iadeyi pazaryerinin panelinden onaylayın.');
    }

    /** Siparişin faturasını pazaryerine iletir. Faturanın daha önce iletilmiş olması hata değildir. */
    public function invoice(Invoices $invoice): void
    {
        throw new MarketplaceException('Faturayı '.$this->marketplace->name.' panelinden yükleyin.');
    }

    // Kategori bilgileri seyrek değişir; Trendyol haftada bir yenilenmesini önerir.

    final public function categories(): array
    {
        return $this->remember('kategoriler', fn () => $this->fetchCategories());
    }

    final public function attributes(string $category): array
    {
        return $this->remember("ozellikler-$category", fn () => $this->fetchAttributes($category));
    }

    final public function values(string $category, string $attribute): array
    {
        return $this->remember("degerler-$category-$attribute", fn () => $this->fetchValues($category, $attribute));
    }

    protected function remember(string $key, callable $value): mixed
    {
        return Cache::remember("pazaryeri-{$this->marketplace->driver}-$key", now()->addWeek(), $value);
    }

    protected function credential(string $key): string
    {
        return (string) ($this->credentials[$key] ?? '');
    }

    abstract protected function http(PendingRequest $http): PendingRequest;

    /** @return array yanıtın JSON gövdesi */
    protected function call(string $method, string $url, array $data = [], bool $missing = false): ?array
    {
        $response = $this->request(fn (PendingRequest $http) => $method === 'GET' ? $http->get($url, $data ?: null) : $http->send($method, $url, ['json' => $data]), $missing ? [404] : []);

        return $response->status() === 404 ? null : ($response->json() ?? []);
    }

    /**
     * @param  callable(PendingRequest): Response  $send
     * @param  int[]  $allowed  hata sayılmayan yanıt kodları
     */
    protected function request(callable $send, array $allowed = []): Response
    {
        $name = $this->marketplace->name;

        try {
            $response = $send($this->http(Http::timeout(30)->connectTimeout(8)->withoutRedirecting()->acceptJson()));
        } catch (ConnectionException) {
            throw new MarketplaceException("$name servisine ulaşılamadı.");
        }

        if (in_array($response->status(), $allowed)) {
            return $response;
        }
        if ($response->failed() || $response->redirect()) {
            throw new MarketplaceException(match ($response->status()) {
                401, 403 => "$name bilgileri kabul etmedi. Bağlantı bilgilerini kontrol edin.",
                429 => "$name kısa sürede çok fazla istek aldı, birazdan yeniden denenecek.",
                502, 503, 504 => "$name şu anda yanıt vermiyor, birazdan yeniden denenecek.",
                default => "$name isteği reddetti: ".Str::limit($this->error($response), 250),
            });
        }

        return $response;
    }

    private function error(Response $response): string
    {
        $body = $response->json();
        $text = data_get($body, 'errors.0.message') ?? data_get($body, 'message') ?? data_get($body, 'reasons.0');

        return is_string($text) && $text !== '' ? $text : 'HTTP '.$response->status();
    }

    /** "Ayşe Nur Yılmaz" => ["Ayşe Nur", "Yılmaz"] */
    protected function splitName(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name));
        $last = count($parts) > 1 ? array_pop($parts) : '';

        return [implode(' ', $parts), $last];
    }
}
