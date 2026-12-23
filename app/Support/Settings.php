<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class Settings
{
    private const CACHE_KEY = 'store.settings';

    private ?array $values = null;

    private ?array $fields = null;

    /** Seçim alanının bu kurulumda sunulan seçenekleri. */
    public static function options(array $field): array
    {
        return array_diff_key($field['options'] ?? [], DemoMode::local() ? [] : array_flip($field['local'] ?? []));
    }

    /** Tüm ayar tanımları, anahtar => tanım. */
    public function fields(): array
    {
        if ($this->fields === null) {
            $this->fields = [];

            foreach (config('store.groups') as $group) {
                foreach ($group['sections'] as $fields) {
                    $this->fields += $fields;
                }
            }
        }

        return $this->fields;
    }

    public function get(string $key, $default = null)
    {
        $field = $this->fields()[$key] ?? [];
        $value = $this->all()[$key] ?? null;

        if ($value !== null && ($field['secret'] ?? false)) {
            try {
                $value = Crypt::decryptString($value);
            } catch (DecryptException) {
                // APP_KEY değişmişse değer okunamaz; panelden yeniden girilmesi gerekir.
                $value = null;
            }
        }

        return $value ?? $default ?? $field['default'] ?? null;
    }

    public function bool(string $key): bool
    {
        return (bool) $this->get($key);
    }

    public function set(array $values): void
    {
        $fields = $this->fields();

        foreach ($values as $key => $value) {
            if (! isset($fields[$key])) {
                continue;
            }

            $value = $value === null ? '' : (string) $value;

            if ($value !== '' && ($fields[$key]['secret'] ?? false)) {
                $value = Crypt::encryptString($value);
            }

            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now()]);
        }

        $this->flush();
    }

    public function flush(): void
    {
        $this->values = null;
        Cache::forget(self::CACHE_KEY);
    }

    private function all(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        // Kurulum tamamlanmadan tablo yoktur; varsayılanlarla devam edilir.
        if (! Installer::installed()) {
            return [];
        }

        return $this->values = Cache::rememberForever(self::CACHE_KEY, fn () => DB::table('settings')->pluck('value', 'key')->all());
    }
}
