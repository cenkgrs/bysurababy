<?php

namespace App\Services\Cargo;

use Carbon\Carbon;

/** Bir gönderinin firmadan alınan son hali. */
class Tracking
{
    /** @param Movement[] $movements */
    public function __construct(public string $state, public string $text, public array $movements = [], public ?string $url = null, public ?Carbon $deliveredAt = null)
    {
        $this->movements = collect($movements)->filter(fn (Movement $m) => $m->text !== '')->sortByDesc(fn (Movement $m) => $m->at?->timestamp ?? 0)->values()->all();
    }
}
