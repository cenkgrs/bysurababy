<?php

namespace App\Services\Payments;

class RefundResult
{
    /** @param array<int|string,int> $remaining iade edilemeyen satırlar; tekrar denemede yalnızca bunlar gönderilir */
    public function __construct(
        public string $status, // done, manual, failed
        public float $amount,
        public ?string $reference = null,
        public ?string $note = null,
        public array $remaining = [],
        public float $remainingAmount = 0,
    ) {}
}
