<?php

namespace App\Services\Cargo\Drivers;

use App\Services\Cargo\CargoDriver;
use App\Services\Cargo\CargoException;
use App\Services\Cargo\Movement;
use App\Services\Cargo\Tracking;
use Carbon\Carbon;

/** Sürat Kargo: önce kargo takip numarasıyla, bulunamazsa mağazanın sipariş koduyla sorgulanır. */
class Surat extends CargoDriver
{
    private const URL = 'https://webservices.suratkargo.com.tr/services.asmx';

    public function track(array $references, Carbon $shippedAt): ?Tracking
    {
        foreach ($references as $reference) {
            foreach (['KargoTakipHareketDetayiV2' => 'KargoTakipNo', 'KargoTakipHareketDetayliV2' => 'WebSiparisKodu'] as $method => $field) {
                if ($movements = $this->movements($method, $field, $reference)) {
                    $last = self::latest($movements);
                    $delivered = collect($movements)->firstWhere('state', 'delivered');

                    return new Tracking($last->state, $last->text, $movements, null, $delivered?->at);
                }
            }
        }

        return null;
    }

    /** @return Movement[] */
    private function movements(string $method, string $field, string $reference): array
    {
        $xml = $this->soap(self::URL, "http://tempuri.org/$method", "<$method xmlns=\"http://tempuri.org/\"><CariKodu>".$this->escape($this->credential('customer_code'))
            .'</CariKodu><Sifre>'.$this->escape($this->credential('password'))."</Sifre><$field>".$this->escape($reference)."</$field></$method>");
        $result = $this->value($xml, $method.'Result');

        if ($result === null) {
            return [];
        }

        // Yanıtın içi metin olarak gelen ikinci bir XML belgesidir.
        $inner = str_starts_with(ltrim($result), '<') ? $this->xml('<r>'.preg_replace('/<\?xml[^>]*\?>/i', '', $result).'</r>') : null;
        if ($inner === null) {
            if (preg_match('/şifre|sifre|yetki|cari/iu', $result)) {
                throw new CargoException('Sürat Kargo: '.mb_substr($result, 0, 180));
            }

            return [];
        }

        $movements = [];
        foreach ($inner->xpath('.//*[*[not(*)]]') ?: [] as $node) {
            $row = [];
            foreach ($node->children() as $child) {
                $row[$child->getName()] = (string) $child;
            }
            $text = $this->pick($row, 'hareket', 'islem', 'islemaciklama', 'islemadi', 'aciklama', 'durum', 'kargodurumu', 'sondurum');
            $at = $this->date($this->pick($row, 'islemtarihi', 'tarih', 'hareketzamani', 'harekettarihi', 'islemzamani'), $this->pick($row, 'saat', 'islemsaati'));

            if ($text && $at) {
                $movements[] = new Movement($text, $at, $this->pick($row, 'sube', 'birim', 'islembirimi', 'subeadi', 'birimadi', 'il'), self::guess($text));
            }
        }

        return $movements;
    }
}
