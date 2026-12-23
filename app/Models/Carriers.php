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
