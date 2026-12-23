<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReturnRequests extends Model
{
    protected $table = 'return_requests';

    protected $guarded = ['id'];

    protected $casts = ['marketplace_items' => 'array'];

    public const STATUSES = ['waiting' => 'Onay bekliyor', 'approved' => 'Ürün bekleniyor', 'completed' => 'Tamamlandı', 'rejected' => 'Reddedildi'];

    public function items(): HasMany
    {
        return $this->hasMany(ReturnItems::class, 'return_request_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Bookings::class, 'request_id', 'request_id');
    }

    public function getStatusTextAttribute(): string
    {
        return self::STATUSES[$this->status];
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['waiting', 'approved']);
    }
}
