<?php

namespace App\Services\Marketplaces;

/** Müşterinin pazaryerinde açtığı iade. */
class RemoteClaim
{
    /**
     * @param  string  $status  approved (ürün yolda), waiting (ürün geldi, onay bekliyor), completed, rejected
     * @param  array<int,array{id:string,line:string,barcode:string}>  $items  her biri tek adet
     */
    public function __construct(
        public string $id,
        public string $number,
        public string $status,
        public string $reason,
        public string $note,
        public array $items,
    ) {}
}
