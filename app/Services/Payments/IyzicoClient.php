<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use Throwable;

/** iyzico REST istemcisi (IYZWSv2 kimlik doğrulaması). */
class IyzicoClient
{
    public function __construct(private string $apiKey, private string $secretKey, private string $baseUrl) {}

    /** Yanıtı dizi olarak döner; bağlantı hatası da aynı biçimde status=failure olur. */
    public function post(string $uri, array $data): array
    {
        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $random = bin2hex(random_bytes(8));

        try {
            $response = Http::timeout(30)->connectTimeout(10)->withHeaders([
                'Accept' => 'application/json',
                'Authorization' => $this->authorization($uri, $body, $random),
                'x-iyzi-rnd' => $random,
            ])->withBody($body, 'application/json')->post($this->baseUrl.$uri);

            return $response->json() ?? $this->failure('iyzico geçersiz yanıt verdi (HTTP '.$response->status().').');
        } catch (Throwable $e) {
            report($e);

            return $this->failure('iyzico servisine ulaşılamadı.');
        }
    }

    public function get(string $uri): array
    {
        try {
            return Http::timeout(15)->withHeaders(['Accept' => 'application/json'])->get($this->baseUrl.$uri)->json() ?? $this->failure('Geçersiz yanıt.');
        } catch (Throwable) {
            return $this->failure('iyzico servisine ulaşılamadı.');
        }
    }

    public function authorization(string $uri, string $body, string $random): string
    {
        $signature = hash_hmac('sha256', $random.$uri.$body, $this->secretKey);

        return 'IYZWSv2 '.base64_encode("apiKey:{$this->apiKey}&randomKey:$random&signature:$signature");
    }

    /** Yanıtın gerçekten iyzico'dan geldiğini doğrular. */
    public function verify(array $values, ?string $signature): bool
    {
        return $signature && hash_equals(hash_hmac('sha256', implode(':', $values), $this->secretKey), $signature);
    }

    /** İmza hesabında tutarların sondaki sıfırları atılır: 10.50 => 10.5 */
    public static function price($value): string
    {
        $value = is_float($value) || is_int($value) ? rtrim(sprintf('%.8F', $value), '0') : (string) $value;

        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }

    private function failure(string $message): array
    {
        return ['status' => 'failure', 'errorCode' => 'connection', 'errorMessage' => $message];
    }
}
