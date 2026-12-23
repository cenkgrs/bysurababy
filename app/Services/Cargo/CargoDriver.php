<?php

namespace App\Services\Cargo;

use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

abstract class CargoDriver
{
    /** Firma bütün geçmişi değil yalnızca son işlemi veriyorsa önceki hareketler korunur. */
    public bool $partial = false;

    public function __construct(protected array $credentials) {}

    /**
     * Gönderiyi sorgular; firma henüz tanımıyorsa null döner.
     *
     * @param  string[]  $references  Denenecek numaralar: önce takip no, sonra sipariş no
     *
     * @throws CargoException Bağlantı veya hesap sorunu varsa
     */
    abstract public function track(array $references, Carbon $shippedAt): ?Tracking;

    protected function credential(string $key): string
    {
        return (string) ($this->credentials[$key] ?? '');
    }

    /** @param callable(PendingRequest): Response $send */
    protected function send(callable $send): Response
    {
        try {
            return $send(Http::timeout(20)->connectTimeout(8)->withoutRedirecting());
        } catch (ConnectionException) {
            throw new CargoException('Kargo firmasının servisine ulaşılamadı.');
        }
    }

    protected function soap(string $url, string $action, string $body): SimpleXMLElement
    {
        $envelope = '<?xml version="1.0" encoding="utf-8"?><soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body>'.$body.'</soap:Body></soap:Envelope>';
        $response = $this->send(fn ($http) => $http->withHeaders(['SOAPAction' => '"'.$action.'"'])->withBody($envelope, 'text/xml; charset=utf-8')->post($url));
        $xml = $this->xml($response->body());

        if ($xml === null) {
            throw new CargoException('Kargo firması geçersiz yanıt verdi (HTTP '.$response->status().').');
        }
        if ($fault = $this->value($xml, 'faultstring')) {
            throw new CargoException('Kargo firması hata döndürdü: '.Str::limit($fault, 180));
        }

        return $xml;
    }

    protected function xml(string $text): ?SimpleXMLElement
    {
        $text = trim($text);

        // Yanıtta DTD beklenmez; dış varlık yükleyen belge okunmaz.
        if ($text === '' || stripos($text, '<!DOCTYPE') !== false || stripos($text, '<!ENTITY') !== false) {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        try {
            // Alt düğümleri ad alanında olan belge "boş" sayıldığı için kısa karşılaştırma kullanılmaz.
            $xml = simplexml_load_string($text, options: LIBXML_NONET);

            return $xml === false ? null : $xml;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /** @return SimpleXMLElement[] Ad alanına bakmadan bu adı taşıyan bütün düğümler */
    protected function nodes(SimpleXMLElement $xml, string $name): array
    {
        return $xml->xpath('.//*[local-name()="'.$name.'"]') ?: [];
    }

    protected function value(SimpleXMLElement $xml, string ...$names): ?string
    {
        foreach ($names as $name) {
            foreach ($this->nodes($xml, $name) as $node) {
                if (trim((string) $node) !== '') {
                    return trim((string) $node);
                }
            }
        }

        return null;
    }

    protected function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** Alan adı biçimi firmaya göre değişir (İŞLEM_TARİHİ, IslemTarihi): sadeleştirilmiş adla ilk dolu değer döner. */
    protected function pick(array $row, string ...$names): ?string
    {
        $values = [];
        foreach ($row as $key => $value) {
            if (is_scalar($value) && trim((string) $value) !== '') {
                $values[self::plain((string) $key)] ??= trim((string) $value);
            }
        }
        foreach ($names as $name) {
            if (isset($values[$name])) {
                return $values[$name];
            }
        }

        return null;
    }

    private static function plain(string $key): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii(str_replace(['İ', 'ı'], ['I', 'i'], $key))));
    }

    /** Firmalar farklı tarih biçimleri kullanır; tanınmayan tarih yok sayılır. */
    protected function date(?string $date, ?string $time = null): ?Carbon
    {
        $date = trim((string) $date);
        $time = trim((string) $time);

        if ($date === '') {
            return null;
        }
        if (preg_match('/^\d{8}$/', $date)) {
            $date = substr($date, 0, 4).'-'.substr($date, 4, 2).'-'.substr($date, 6);
        } elseif (preg_match('#^(\d{1,2})[./-](\d{1,2})[./-](\d{4})(.*)$#', $date, $m)) {
            $date = "$m[3]-$m[2]-$m[1]$m[4]";
        }
        if (preg_match('/^\d{6}$/', $time)) {
            $time = implode(':', str_split($time, 2));
        }

        try {
            $at = Carbon::parse(trim($date.($time !== '' && ! preg_match('/\d:\d/', $date) ? ' '.$time : '')), 'Europe/Istanbul')->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }

        return $at->year > 2000 ? $at : null;
    }

    /** Kod bilinmiyorsa durum, firmanın yazdığı açıklamadan çıkarılır. */
    protected static function guess(string $text): string
    {
        $text = Str::lower(Str::ascii(str_replace(['İ', 'ı'], ['I', 'i'], $text)));

        return match (true) {
            Str::contains($text, ['iptal']) => 'cancelled',
            Str::contains($text, ['iade', 'gondericiye', 'geri don']) => 'returned',
            Str::contains($text, ['edilemedi', 'adreste yok', 'kabul edilmedi', 'devir', 'bulunamadi']) => 'failed',
            (bool) preg_match('/teslim edildi|teslim edilmistir|teslimat tamamlandi/', $text) && ! Str::contains($text, ['subeye', 'kuryeye', 'kargoya', 'birime']) => 'delivered',
            Str::contains($text, ['dagitim', 'kuryeye', 'teslimatta', 'dagitici']) && ! Str::contains($text, ['dagitim merkez', 'dagitim subesi']) => 'delivery',
            Str::contains($text, ['hazirlandi', 'olusturuldu', 'kaydi alindi']) => 'created',
            default => 'transit',
        };
    }

    /** @param Movement[] $movements */
    protected static function latest(array $movements): ?Movement
    {
        return collect($movements)->sortBy(fn (Movement $m) => $m->at?->timestamp ?? 0)->last();
    }
}
