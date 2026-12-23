<?php

namespace App\Services\Cargo\Drivers;

use App\Services\Cargo\CargoDriver;
use App\Services\Cargo\CargoException;
use App\Services\Cargo\Movement;
use App\Services\Cargo\Tracking;
use Carbon\Carbon;

/** Aras Kargo: GetQueryJSON. Sorgu 1 gönderinin son halini, sorgu 9 hareketlerini verir. */
class Aras extends CargoDriver
{
    private const URL = 'https://customerservices.araskargo.com.tr/ArasCargoCustomerIntegrationService/ArasCargoIntegrationService.svc';

    public function track(array $references, Carbon $shippedAt): ?Tracking
    {
        $number = $references[0];
        $cargo = $this->query(1, $number)[0] ?? null;

        if (! $cargo) {
            return null;
        }

        $movements = [];
        foreach ($this->query(9, $number) as $row) {
            $text = $this->pick($row, 'islem', 'islemaciklama', 'hareket', 'aciklama', 'durumu', 'durum');
            if ($text) {
                $movements[] = new Movement($text, $this->date($this->pick($row, 'islemtarihi', 'tarih', 'harekettarihi'), $this->pick($row, 'islemsaati', 'saat')),
                    $this->pick($row, 'sube', 'birim', 'subeadi', 'il'), self::guess($text));
            }
        }

        $text = $this->pick($cargo, 'durumu', 'durum') ?? (self::latest($movements)?->text ?? '');
        $delivered = $this->date($this->pick($cargo, 'teslimtarihi', 'teslimtarih'), $this->pick($cargo, 'teslimsaati', 'teslimsaat'));

        return new Tracking(self::guess($text), $text, $movements, null, $delivered);
    }

    private function query(int $type, string $number): array
    {
        $login = '<LoginInfo><UserName>'.$this->escape($this->credential('username')).'</UserName><Password>'.$this->escape($this->credential('password')).'</Password><CustomerCode>'.$this->escape($this->credential('customer_code')).'</CustomerCode></LoginInfo>';
        $info = '<QueryInfo><QueryType>'.$type.'</QueryType><TrackingNumber>'.$this->escape($number).'</TrackingNumber></QueryInfo>';

        // Bu iki alan metindir; içindeki XML ayrıca kaçırılır.
        $xml = $this->soap(self::URL, 'http://tempuri.org/IArasCargoIntegrationService/GetQueryJSON', '<GetQueryJSON xmlns="http://tempuri.org/"><loginInfo>'.$this->escape($login).'</loginInfo><queryInfo>'.$this->escape($info).'</queryInfo></GetQueryJSON>');
        $result = $this->value($xml, 'GetQueryJSONResult');

        if ($result === null) {
            return [];
        }

        $data = json_decode($result, true);
        if (! is_array($data)) {
            throw new CargoException('Aras Kargo: '.mb_substr(strip_tags($result), 0, 180));
        }

        // {"QueryResult": {"Cargo": [...]}}; tek kayıtta liste yerine nesne gelir.
        $rows = $data['QueryResult'] ?? $data;
        while (is_array($rows) && count($rows) === 1 && is_array(reset($rows)) && ! array_is_list($rows)) {
            $rows = reset($rows);
        }

        return ! $rows || ! is_array($rows) ? [] : (array_is_list($rows) ? array_values(array_filter($rows, 'is_array')) : [$rows]);
    }
}
