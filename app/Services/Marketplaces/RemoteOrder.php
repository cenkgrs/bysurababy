<?php

namespace App\Services\Marketplaces;

use Carbon\Carbon;

/** Pazaryerindeki bir sipariş paketi. */
class RemoteOrder
{
    /**
     * @param  int  $status  Bookings durum sabiti
     * @param  array{name:string,surname:string,email:string,phone:string,city:string,district:string,address:string,zip_no:string}  $shipping
     * @param  array{name:string,surname:string,phone:string,city:string,district:string,address:string,zip_no:string,firm_name:string,tax_authority:string,tax_no:string}  $billing
     * @param  array<int,array{id:string,barcode:string,sku:string,name:string,variant:string,quantity:int,price:float}>  $lines
     */
    public function __construct(
        public string $package,
        public string $number,
        public int $status,
        public Carbon $placedAt,
        public array $shipping,
        public array $billing,
        public array $lines,
        public string $carrier = '',
        public string $trackingNo = '',
        public string $trackingUrl = '',
        public ?Carbon $changedAt = null,
    ) {}
}
