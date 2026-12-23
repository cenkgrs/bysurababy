<?php

namespace App\Services\Cargo\Drivers;

use App\Services\Cargo\CargoDriver;
use App\Services\Cargo\CargoException;
use App\Services\Cargo\Movement;
use App\Services\Cargo\Tracking;
use Carbon\Carbon;

/** PTT Kargo: GonderiHareketV2 / barkodSorgu. Yalnızca kabul, son işlem ve teslim bilgisini verir. */
class Ptt extends CargoDriver
{
    public bool $partial = true;

    private const URL = 'https://pttws.ptt.gov.tr/GonderiHareketV2/services/Sorgu';

    public function track(array $references, Carbon $shippedAt): ?Tracking
    {
        $xml = $this->soap(self::URL, 'urn:barkodSorgu', '<p:barkodSorgu xmlns:p="http://hareket.ptt.gov.tr" xmlns:x="http://hareket.ptt.gov.tr/xsd"><p:input>'
            .'<x:barkod>'.$this->escape($references[0]).'</x:barkod>'
            .'<x:musteri_no>'.$this->escape($this->credential('customer_code')).'</x:musteri_no>'
            .'<x:sifre>'.$this->escape($this->credential('password')).'</x:sifre></p:input></p:barkodSorgu>');

        $movements = array_values(array_filter([
            $this->movement($xml, 'Kabul edildi', 'kabulTarih', 'kabulIsyeri', 'transit'),
            $this->movement($xml, $this->value($xml, 'sonIslemAciklama') ?? '', 'sonIslemTarih', 'sonIslemIsyeri'),
        ]));

        if (! $movements) {
            $message = $this->value($xml, 'aciklama') ?? '';
            if (preg_match('/şifre|sifre|yetki|müşteri|musteri/iu', $message)) {
                throw new CargoException('PTT Kargo: '.mb_substr($message, 0, 180));
            }

            return null;
        }

        $last = end($movements);
        $state = match (true) {
            $this->text($xml, 'gonTeslimTarih') !== null, $this->text($xml, 'iadeTarih') !== null => 'returned',
            $this->text($xml, 'aliciTeslimTarih') !== null => 'delivered',
            default => $last->state,
        };

        return new Tracking($state, $last->text, $movements, null, $this->date($this->text($xml, 'aliciTeslimTarih')));
    }

    private function movement($xml, string $text, string $date, string $place, ?string $state = null): ?Movement
    {
        $at = $this->date($this->text($xml, $date));

        return $at && $text !== '' ? new Movement($text, $at, $this->text($xml, $place), $state ?? self::guess($text)) : null;
    }

    /** Boş alanlar "-" veya "0" olarak gelebilir. */
    private function text($xml, string $name): ?string
    {
        $value = $this->value($xml, $name);

        return in_array($value, [null, '-', '0'], true) ? null : $value;
    }
}
