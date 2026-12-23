<?php

namespace App\Models;

use App\Services\Marketplaces\MarketplaceDriver;
use App\Services\Marketplaces\MarketplaceException;
use App\Support\DemoMode;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Marketplaces extends Model
{
    protected $table = 'marketplaces';

    protected $guarded = ['id'];

    protected $hidden = ['credentials'];

    protected $casts = ['credentials' => 'encrypted:array', 'options' => 'array', 'active' => 'boolean', 'orders_from' => 'datetime', 'orders_at' => 'datetime', 'synced_at' => 'datetime'];

    /** Bu kurulumda seçilebilen pazaryerleri. */
    public static function drivers(): array
    {
        return array_filter(config('marketplaces.drivers'), fn ($key) => $key !== 'deneme' || DemoMode::local(), ARRAY_FILTER_USE_KEY);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(MarketplaceListings::class, 'marketplace_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(MarketplaceCategories::class, 'marketplace_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(MarketplaceTasks::class, 'marketplace_id');
    }

    public function getNameAttribute(): string
    {
        return config("marketplaces.drivers.$this->driver.label", $this->driver);
    }

    /** APP_KEY değişmişse okunamaz ve panelden yeniden girilmesi gerekir. */
    public function getSecretsAttribute(): array
    {
        try {
            return $this->credentials ?? [];
        } catch (DecryptException) {
            return [];
        }
    }

    public function getConnectedAttribute(): bool
    {
        if (! isset(self::drivers()[$this->driver])) {
            return false;
        }
        $secrets = $this->secrets;

        return collect(config("marketplaces.drivers.$this->driver.fields"))->keys()->every(fn ($field) => ($secrets[$field] ?? '') !== '');
    }

    public function option(string $key): mixed
    {
        return $this->options[$key] ?? config("marketplaces.drivers.$this->driver.options.$key.2");
    }

    public function driver(): MarketplaceDriver
    {
        if (! $this->connected) {
            throw new MarketplaceException('Önce '.$this->name.' bağlantı bilgilerini girip kaydedin.');
        }
        $class = config("marketplaces.drivers.$this->driver.class");

        return new $class($this);
    }
}
