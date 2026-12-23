<?php

namespace App\Models;

use Carbon\Carbon;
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

    /** Pazaryeri siparişinde firma adı pazaryerinden gelir. */
    public function getCarrierLabelAttribute(): ?string
    {
        return $this->carrier_name ?: $this->carrier?->name;
    }

    /** Firmanın bildirdiği son durum, kendi sözleriyle; sipariş durumundan ayrı gösterilir. */
    public function getStatusTextAttribute(): ?string
    {
        if ($this->state) {
            return ($this->movements[0]['text'] ?? null) ?: $this->state_text ?: config("cargo.states.$this->state");
        }

        return $this->carrier?->connected ? 'Firmadan henüz bilgi gelmedi' : null;
    }

    public function getStatusDetailAttribute(): string
    {
        $last = $this->movements[0] ?? null;

        return collect([$last && $last['at'] ? Carbon::parse($last['at'])->translatedFormat('d F, H:i') : null, $last['place'] ?? null, $this->carrier_label])->filter()->implode(' · ');
    }

    public function getToneAttribute(): string
    {
        return ['delivered' => 'good', 'failed' => 'wait', 'returned' => 'wait', 'cancelled' => 'bad'][$this->state] ?? '';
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
