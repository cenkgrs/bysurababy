<?php

namespace App\Models;

use App\Services\Payments\IyzicoSimulator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payments extends Model
{
    protected $table = 'payments';

    protected $guarded = ['id'];

    protected $casts = [
        'transactions' => 'array',
        'paid_at' => 'datetime',
        'amount' => 'float',
        'paid_amount' => 'float',
    ];

    public function getIsDemoAttribute(): bool
    {
        return str_starts_with((string) $this->token, IyzicoSimulator::PREFIX);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Bookings::class, 'request_id', 'request_id');
    }
}
