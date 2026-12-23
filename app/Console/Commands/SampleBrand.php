<?php

namespace App\Console\Commands;

use App\Support\DemoMode;
use App\Support\Settings;
use Illuminate\Console\Command;

/** Vitrini göstermek için örnek marka. Yalnızca geliştirme bilgisayarında çalışır, müşteri paketine girmez. */
class SampleBrand extends Command
{
    protected $signature = 'store:sample-brand {--delete : Örnek markayı kaldırır}';

    protected $description = 'Mağazaya örnek ad, logo ve sekme simgesi koyar';

    private const BRAND = [
        'store_name' => 'Mirvane', 'logo' => 'demo/marka/logo.png', 'favicon' => 'demo/marka/simge.png',
        'store_slogan' => 'Her güne yakışan parçalar',
        'store_description' => 'Günlük giyim, ayakkabı ve aksesuarda sade ve rahat tasarımlar.',
    ];

    public function handle(Settings $settings): int
    {
        if (! DemoMode::local()) {
            $this->error('Örnek marka yalnızca yerel adreste (localhost veya .test) eklenir.');

            return self::FAILURE;
        }

        $defaults = array_map(fn ($field) => (string) ($field['default'] ?? ''), array_intersect_key($settings->fields(), self::BRAND));
        [$from, $to] = $this->option('delete') ? [self::BRAND, $defaults] : [$defaults, self::BRAND];

        // Panelden girilmiş değerlere dokunulmaz.
        $changes = array_filter($to, fn ($value, $key) => (string) setting($key) === $from[$key], ARRAY_FILTER_USE_BOTH);
        $settings->set($changes);

        $this->info($changes ? count($changes).' alan güncellendi. Mağaza adı: '.setting('store_name') : 'Değişecek alan yok, panelden girilen bilgiler korundu.');

        return self::SUCCESS;
    }
}
