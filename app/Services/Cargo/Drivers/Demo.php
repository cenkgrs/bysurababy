<?php

namespace App\Services\Cargo\Drivers;

use App\Services\Cargo\CargoDriver;
use App\Services\Cargo\Movement;
use App\Services\Cargo\Tracking;
use App\Support\DemoMode;
use Carbon\Carbon;

/** Kargo hesabı olmadan ekranları görmek için: her dakika yeni bir örnek hareket üretir. */
class Demo extends CargoDriver
{
    private const STEPS = [
        ['Gönderi şubeye teslim edildi', 'Kadıköy Şubesi / İstanbul', 'transit'],
        ['Transfer merkezine gönderildi', 'Tuzla Transfer Merkezi / İstanbul', 'transit'],
        ['Teslimat şubesine ulaştı', 'Bornova Şubesi / İzmir', 'transit'],
        ['Kurye dağıtıma çıktı', 'Bornova Şubesi / İzmir', 'delivery'],
        ['Teslim edildi', 'Bornova Şubesi / İzmir', 'delivered'],
    ];

    public static function allowed(): bool
    {
        return (bool) (config('store.demo_payment') ?? DemoMode::local());
    }

    public function track(array $references, Carbon $shippedAt): ?Tracking
    {
        if (! self::allowed()) {
            return null;
        }

        $movements = [];
        foreach (self::STEPS as $minute => [$text, $place, $state]) {
            $at = $shippedAt->copy()->addMinutes($minute);
            if ($at->isPast()) {
                $movements[] = new Movement($text, $at, $place, $state);
            }
        }

        $last = end($movements) ?: null;

        return $last ? new Tracking($last->state, $last->text, $movements, null, $last->state === 'delivered' ? $last->at : null) : null;
    }
}
