<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Invoices extends Model
{
    protected $table = 'invoices';

    protected $guarded = ['id'];

    protected $casts = ['data' => 'array', 'total' => 'float', 'vat' => 'float', 'tried_at' => 'datetime', 'issued_at' => 'datetime', 'cancelled_at' => 'datetime', 'notified_at' => 'datetime', 'market_at' => 'datetime', 'next_at' => 'datetime'];

    /** Durumlar: [etiket, rozet rengi] */
    public const STATES = [
        'sending' => ['Gönderiliyor', 'info'],
        'waiting' => ['İşleniyor', 'warning'],
        'issued' => ['Kesildi', 'success'],
        'failed' => ['Kesilemedi', 'danger'],
        'cancelled' => ['İptal', 'secondary'],
    ];

    public const KINDS = ['earchive' => 'e-Arşiv Fatura', 'einvoice' => 'e-Fatura', 'manual' => 'Yüklenen fatura', 'external' => 'Dışarıda kesildi'];

    /** Mağazanın elle eklediği veya deneme amaçlı kayıtlar; silinmesi resmi bir işlem değildir. */
    private const LOCAL = ['manual', 'external', 'deneme'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Bookings::class, 'request_id', 'request_id');
    }

    /** İlgilenilmesi gerekenler: kesilemeyen veya iptal edilen siparişte geçerli kalan faturalar ve pazaryerine iletilemeyenler. */
    public static function problems(): Builder
    {
        return static::where(fn ($q) => $q
            ->where(fn ($q) => $q->where('state', 'failed')->whereHas('booking', fn ($b) => $b->whereIn('status', Bookings::INVOICEABLE)))
            ->orWhere(fn ($q) => $q->whereIn('state', ['waiting', 'issued'])->whereNotIn('kind', ['external'])->whereHas('booking', fn ($b) => $b->where('status', Bookings::CANCELLED)))
            ->orWhere(fn ($q) => $q->where('state', 'issued')->whereNull('market_at')->whereNotNull('market_error')));
    }

    /** Panelde gösterilecek sorun metni. */
    public function getProblemAttribute(): ?string
    {
        if ($this->state !== 'failed' && $this->state !== 'cancelled' && $this->kind !== 'external' && $this->booking->status === Bookings::CANCELLED) {
            return 'Sipariş iptal edildi ama faturası hâlâ geçerli. '.match (true) {
                in_array($this->driver, ['manual']) => 'Faturayı kestiğiniz yerden iptal edip buradan kaldırın.',
                $this->cancellable && ! $this->to_company => 'Faturayı iptal edin.',
                $this->cancellable => 'Alıcı şirket olduğu için önce onayını alın, sonra faturayı iptal edin.',
                default => 'Entegratörünüzün panelinden iptal edin veya alıcıdan iade faturası isteyin.',
            };
        }

        return $this->error ?: $this->market_error;
    }

    public function getKindTextAttribute(): string
    {
        return self::KINDS[$this->kind] ?? 'Fatura';
    }

    public function getIsDemoAttribute(): bool
    {
        return $this->driver === 'deneme';
    }

    public function getRemovableAttribute(): bool
    {
        return in_array($this->driver, self::LOCAL) || ($this->state === 'failed' && ! $this->tried_at);
    }

    /** Açılabilecek bir belgesi var mı? */
    public function getViewableAttribute(): bool
    {
        return $this->file !== null || ($this->is_demo && $this->data !== null && $this->number !== null);
    }

    public function getFileNameAttribute(): string
    {
        return 'Fatura-'.preg_replace('/[^A-Za-z0-9]/', '', $this->number ?: $this->booking->order_no).'.pdf';
    }

    /** Girişsiz açılan adres; siparişin gizli anahtarını taşır. */
    public function getPublicUrlAttribute(): string
    {
        return route('order.invoice', [$this->booking->request_id, $this->booking->public_token]);
    }

    /** Kargoya verilmeden iptal edilen siparişin e-Arşiv faturası süresi içindeyse iptal edilebilir; sonrası iadedir. */
    public function getCancellableAttribute(): bool
    {
        return $this->kind === 'earchive' && in_array($this->state, ['waiting', 'issued']) && ! $this->booking->cargo?->cargo_date
            && $this->issued_at?->copy()->addDays(config('invoices.cancel_days'))->isFuture();
    }

    /** İptal için alıcının da onayı gereken şirket faturası. */
    public function getToCompanyAttribute(): bool
    {
        return ($this->data['buyer']['tax_no'] ?? null) !== config('invoices.consumer_tax_no');
    }

    public function response()
    {
        abort_unless($this->viewable, 404);

        return $this->is_demo
            ? response()->view('invoices.document', ['data' => $this->data, 'kind' => $this->kind, 'number' => $this->number, 'uuid' => $this->uuid, 'stamp' => $this->state === 'cancelled' ? 'İPTAL EDİLDİ' : 'ÖRNEKTİR, GEÇERSİZDİR'])
            : Storage::disk('local')->response($this->file, $this->file_name, ['Content-Type' => 'application/pdf']);
    }
}
