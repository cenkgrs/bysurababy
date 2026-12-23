<?php

namespace App\Services\Cargo;

use Carbon\Carbon;

/** Kargo firmasından gelen tek bir hareket. */
class Movement
{
    public function __construct(public string $text, public ?Carbon $at = null, public ?string $place = null, public ?string $state = null) {}

    public function toArray(): array
    {
        return ['text' => mb_substr($this->text, 0, 250), 'at' => $this->at?->format('Y-m-d H:i:s'), 'place' => $this->place ? mb_substr($this->place, 0, 120) : null, 'state' => $this->state];
    }
}
