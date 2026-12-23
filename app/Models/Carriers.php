<?php

namespace App\Models;

use App\Services\Cargo\Drivers\Demo;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;

class Carriers extends Model
{
    protected $table = 'carriers';

    protected $guarded = ['id'];

    protected $hidden = ['credentials'];

    protected $casts = ['credentials' => 'encrypted:array'];

    /** Takip servisi bilgileri; APP_KEY değişmişse okunamaz ve panelden yeniden girilmesi gerekir. */
    public function getSecretsAttribute(): array
    {
        try {
            return $this->credentials ?? [];
        } catch (DecryptException) {
            return [];
        }
    }

    /** Faturaya yazılacak taşıyıcı. @return array{0:string,1:string}|null [unvan, vergi no] */
    public function getLegalAttribute(): ?array
    {
        $known = self::knownLegal($this->name);
        $taxNo = $this->tax_no ?: ($known[1] ?? null);

        return $taxNo ? [$this->legal_name ?: ($known[0] ?? $this->name), $taxNo] : null;
    }

    /** Bilinen firmaların unvanı ve vergi numarası adından bulunur. */
    public static function knownLegal(?string $name): ?array
    {
        $name = mb_strtolower(strtr((string) $name, ['I' => 'ı', 'İ' => 'i']));

        return collect(config('invoices.carriers'))->first(fn ($legal, $word) => $name !== '' && str_contains($name, $word));
    }

    /** Servis seçilmiş ve bütün bilgileri girilmiş mi? */
    public function getConnectedAttribute(): bool
    {
        if (! $definition = config("cargo.drivers.$this->driver")) {
            return false;
        }
        if ($this->driver === 'deneme') {
            return Demo::allowed();
        }

        $secrets = $this->secrets;

        return collect($definition['fields'])->keys()->every(fn ($field) => ($secrets[$field] ?? '') !== '');
    }
}
