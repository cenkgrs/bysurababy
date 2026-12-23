<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CargoInformations extends Model
{
    protected $table = 'cargo_informations';

    protected $guarded = ['id'];

    protected $casts = ['cargo_date' => 'datetime', 'delivery_date' => 'datetime', 'checked_at' => 'datetime', 'movements' => 'array'];

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carriers::class, 'carrier_id');
    }

    /** Kargo firmasının takip sayfası; firma adresindeki {no} takip numarasıyla değişir. */
    public function getTrackingLinkAttribute(): ?string
    {
        if ($this->carrier_url) {
            return $this->carrier_url;
        }
        if (! $this->tracking_no || ! $this->carrier?->tracking_url) {
            return null;
        }

        return str_replace('{no}', rawurlencode($this->tracking_no), $this->carrier->tracking_url);
    }
}
