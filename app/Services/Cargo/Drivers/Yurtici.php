<?php

namespace App\Services\Cargo\Drivers;

use App\Services\Cargo\CargoDriver;
use App\Services\Cargo\CargoException;
use App\Services\Cargo\Movement;
use App\Services\Cargo\Tracking;
use Carbon\Carbon;
use SimpleXMLElement;

/** Yurtiçi Kargo: ShippingOrderDispatcherServices / queryShipment. Gönderi, mağazanın verdiği kargo anahtarıyla bulunur. */
class Yurtici extends CargoDriver
{
    private const URL = 'https://ws.yurticikargo.com/KOPSWebServices/ShippingOrderDispatcherServices';

    private const STATES = ['NOP' => 'created', 'IND' => 'delivery', 'ISR' => 'transit', 'CNL' => 'cancelled', 'ISC' => 'cancelled', 'BI' => 'cancelled', 'DLV' => 'delivered'];

    private const EVENTS = ['BD' => 'created', 'GT' => 'transit', 'YK' => 'transit', 'IN' => 'transit', 'DG' => 'delivery', 'TS' => 'delivered', 'TE' => 'delivered', 'IA' => 'returned'];

    public function track(array $references, Carbon $shippedAt): ?Tracking
    {
        $keys = implode('', array_map(fn ($key) => '<keys>'.$this->escape($key).'</keys>', $references));
        $xml = $this->soap(self::URL, '', '<q:queryShipment xmlns:q="http://yurticikargo.com.tr/ShippingOrderDispatcherServices">'
            .'<wsUserName>'.$this->escape($this->credential('username')).'</wsUserName>'
            .'<wsPassword>'.$this->escape($this->credential('password')).'</wsPassword>'
            .'<wsLanguage>TR</wsLanguage>'.$keys
            .'<keyType>0</keyType><addHistoricalData>true</addHistoricalData><onlyTracking>false</onlyTracking></q:queryShipment>');

        if ($this->value($xml, 'outFlag') !== '0') {
            throw new CargoException('Yurtiçi Kargo: '.($this->value($xml, 'errMessage', 'outResult') ?? 'sorgu kabul edilmedi.'));
        }

        // Anahtarlardan yalnızca biri kayıtlı olabilir; hatasız dönen ilk gönderi alınır.
        foreach ($this->nodes($xml, 'shippingDeliveryDetailVO') as $detail) {
            if (in_array((string) $detail->errCode, ['', '0'], true) && (string) $detail->operationStatus !== '') {
                return $this->read($detail);
            }
        }

        return null;
    }

    private function read(SimpleXMLElement $detail): Tracking
    {
        $movements = [];
        foreach ($this->nodes($detail, 'invDocCargoVOArray') as $row) {
            $reason = trim((string) $row->reasonName);
            $event = trim((string) $row->eventName);
            $movements[] = new Movement(
                $event.($reason !== '' && strcasecmp($reason, 'Sorun Yok') && $reason !== $event ? ' - '.$reason : ''),
                $this->date((string) $row->eventDate, (string) $row->eventTime),
                implode(' / ', array_filter([trim((string) $row->unitName), trim((string) $row->cityName)])) ?: null,
                self::EVENTS[strtoupper(trim((string) $row->eventId))] ?? 'transit',
            );
        }

        $item = $this->nodes($detail, 'shippingDeliveryItemDetailVO')[0] ?? null;
        $state = self::STATES[strtoupper(trim((string) $detail->operationStatus))] ?? 'transit';

        // 2: iade gönderisi yolda, 3: göndericiye teslim edildi.
        if ($item && in_array((string) $item->returnStatus, ['2', '3'], true)) {
            $state = 'returned';
        }

        return new Tracking($state, (string) $detail->operationMessage, $movements, $item ? ((string) $item->trackingUrl ?: null) : null,
            $item ? $this->date((string) $item->deliveryDate, (string) $item->deliveryTime) : null);
    }
}
