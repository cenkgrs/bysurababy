<?php

namespace App\Models;

use App\Services\Invoices\InvoiceService;
use App\Services\Payments\PaymentManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Bookings extends Model
{
    protected $table = 'bookings';

    protected $guarded = ['id'];

    public const AWAITING_PAYMENT = 0;

    public const RECEIVED = 1;

    public const PREPARING = 2;

    public const SHIPPED = 3;

    public const DELIVERED = 4;

    public const CANCELLED = 5;

    public const RETURN_REQUESTED = 6;

    public const RETURNED = 7;

    public const INCOMPLETE = 8;

    public const STATUSES = [
        self::AWAITING_PAYMENT => 'Ödeme Bekleniyor',
        self::RECEIVED => 'Sipariş Alındı',
        self::PREPARING => 'Siparişiniz Hazırlanıyor',
        self::SHIPPED => 'Kargoya Verildi',
        self::DELIVERED => 'Teslim Edildi',
        self::CANCELLED => 'İptal Edildi',
        self::RETURN_REQUESTED => 'İade Talebi Oluşturuldu',
        self::RETURNED => 'İade Edildi',
        self::INCOMPLETE => 'Ödeme Tamamlanmadı',
    ];

    /** Paneldeki kısa adlar; sırası sipariş listesindeki sekmelerin sırasıdır. */
    public const SHORT_STATUSES = [
        self::RECEIVED => 'Yeni',
        self::PREPARING => 'Hazırlanıyor',
        self::SHIPPED => 'Kargoda',
        self::DELIVERED => 'Teslim edildi',
        self::AWAITING_PAYMENT => 'Ödeme bekliyor',
        self::RETURN_REQUESTED => 'İade talebi',
        self::RETURNED => 'İade edildi',
        self::CANCELLED => 'İptal',
        self::INCOMPLETE => 'Yarım kaldı',
    ];

    public const BADGES = [0 => 'warning', 1 => 'dark', 2 => 'primary', 3 => 'info', 4 => 'success', 5 => 'danger', 6 => 'warning', 7 => 'secondary', 8 => 'light'];

    protected $casts = [
        'status' => 'integer',
        'cargo_price' => 'float',
        'payment_fee' => 'float',
        'total_price' => 'float',
        'grand_total' => 'float',
        'refunded_total' => 'float',
        'total_earning' => 'float',
        'stock_reserved' => 'boolean',
        'paid_at' => 'datetime',
        'cancel_date' => 'datetime',
        'cargo_date' => 'datetime',
        'delivered_at' => 'datetime',
        'contract_accepted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updated(function (Bookings $booking) {
            if ($booking->wasChanged('status')) {
                InvoiceService::statusChanged($booking);
            }
        });
    }

    public function booking_items(): HasMany
    {
        return $this->hasMany(BookingItems::class, 'request_id', 'request_id');
    }

    public function billing(): HasOne
    {
        return $this->hasOne(BillingInformations::class, 'request_id', 'request_id');
    }

    public function contact(): HasOne
    {
        return $this->hasOne(Contacts::class, 'request_id', 'request_id');
    }

    public function cargo(): HasOne
    {
        return $this->hasOne(CargoInformations::class, 'request_id', 'request_id');
    }

    public function marketplace(): BelongsTo
    {
        return $this->belongsTo(Marketplaces::class, 'marketplace_id');
    }

    /** Siparişin geldiği yer; mağazanın kendi siparişinde ödeme yöntemi. */
    public function getChannelAttribute(): string
    {
        return $this->marketplace?->name ?? PaymentManager::label($this->payment_method);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payments::class, 'request_id', 'request_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refunds::class, 'request_id', 'request_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ReturnRequests::class, 'request_id', 'request_id')->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoices::class, 'request_id', 'request_id')->latest('id');
    }

    /** Siparişin geçerli faturası; iptal edilen sayılmaz. */
    public function getInvoiceAttribute(): ?Invoices
    {
        return $this->invoices->firstWhere('state', '!=', 'cancelled');
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvents::class, 'request_id', 'request_id')->latest('id');
    }

    /** Ödemesi tamamlanmamış kart denemeleri dışındaki gerçek siparişler. */
    public function scopeReal($query)
    {
        return $query->where('status', '!=', self::INCOMPLETE)
            ->where(fn ($q) => $q->where('status', '!=', self::AWAITING_PAYMENT)->orWhere('payment_method', '!=', 'iyzico'));
    }

    /** Faturası kesilebilecek siparişler: ödemesi alınmış veya kapıda ödenecek, iptal ya da tümüyle iade edilmemiş. */
    public const INVOICEABLE = [self::RECEIVED, self::PREPARING, self::SHIPPED, self::DELIVERED, self::RETURN_REQUESTED];

    public function scopeUninvoiced($query)
    {
        return $query->whereIn('status', self::INVOICEABLE)->whereDoesntHave('invoices', fn ($q) => $q->where('state', '!=', 'cancelled'));
    }

    /** Ciroya sayılan siparişler. */
    public function scopeSold($query)
    {
        return $query->whereIn('status', [self::RECEIVED, self::PREPARING, self::SHIPPED, self::DELIVERED, self::RETURN_REQUESTED, self::RETURNED]);
    }

    public function getStatusTextAttribute(): string
    {
        return self::STATUSES[$this->status];
    }

    public function getShortStatusAttribute(): string
    {
        return self::SHORT_STATUSES[$this->status];
    }

    /** Açık sipariş sayfası bu özet değişince yenilenir; değişikliği panel veya başka bir sayfa yapmış da olabilir. */
    public function getStampAttribute(): string
    {
        return md5(json_encode([$this->status, $this->cargo?->carrier_id, $this->cargo?->state, $this->cargo?->movements, $this->invoice?->state, $this->invoice?->viewable]));
    }

    public function getBadgeAttribute(): string
    {
        return self::BADGES[$this->status];
    }

    public function getPublicUrlAttribute(): string
    {
        return route('order.public', [$this->request_id, $this->public_token]);
    }

    public function canCancel(): bool
    {
        return in_array($this->status, [self::AWAITING_PAYMENT, self::RECEIVED, self::PREPARING]);
    }

    public function canReturn(): bool
    {
        // Pazaryeri siparişinin iadesi pazaryerinde açılır.
        if ($this->marketplace_id || ! in_array($this->status, [self::SHIPPED, self::DELIVERED]) || ! in_array($this->payment_status, ['paid', 'partial_refund'])) {
            return false;
        }

        if ($this->returns->contains(fn ($r) => $r->isOpen()) || ! $this->booking_items->contains(fn ($i) => $i->returnable > 0)) {
            return false;
        }

        return ! $this->delivered_at || $this->delivered_at->copy()->addDays((int) setting('return_days'))->endOfDay()->isFuture();
    }
}
