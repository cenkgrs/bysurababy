<?php

namespace App\Services;

use App\Mail\StoreMail;
use App\Models\Bookings;
use App\Models\Invoices;
use App\Models\Messages;
use App\Models\ReturnRequests;
use App\Services\Payments\BankTransferGateway;
use App\Services\Payments\PaymentManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** E-posta bildirimleri. SMTP ayarlanmamışsa sessizce atlanır; gönderim hatası siparişi asla bozmaz. */
class Notifier
{
    public function orderPlaced(Bookings $booking): void
    {
        $lines = ['Siparişinizi aldık. Sipariş numaranız: '.$booking->order_no];

        if ($booking->payment_method === 'bank' && $booking->payment_status !== 'paid') {
            $lines[] = 'Ödeme tutarı: '.money($booking->grand_total).' ₺. Açıklama kısmına sipariş numaranızı yazmayı unutmayın.';
            $lines = array_merge($lines, BankTransferGateway::accounts());
        } elseif ($booking->payment_method === 'bank') {
            $lines = ['Ödemeniz bize ulaştı, siparişinizi hazırlamaya başlıyoruz. Sipariş numaranız: '.$booking->order_no];
        }

        $this->toCustomer($booking, $booking->payment_method === 'bank' && $booking->payment_status === 'paid' ? 'Ödemeniz alındı' : 'Siparişiniz alındı', $lines, true);

        $this->toStore('Yeni sipariş: '.$booking->order_no, [
            $booking->contact->name.' '.$booking->contact->surname.' - '.money($booking->grand_total).' ₺ ('.PaymentManager::label($booking->payment_method).')',
        ], 'Siparişi aç', route('admin.reports.sale', $booking->request_id), $booking);
    }

    /** Pazaryeri siparişi: yalnızca mağazaya haber verilir. */
    public function marketplaceOrder(Bookings $booking): void
    {
        $this->toStore('Yeni '.$booking->channel.' siparişi: '.$booking->marketplace_order, [
            $booking->contact->name.' '.$booking->contact->surname.' - '.money($booking->grand_total).' ₺',
        ], 'Siparişi aç', route('admin.reports.sale', $booking->request_id));
    }

    public function shipped(Bookings $booking): void
    {
        $cargo = $booking->cargo()->with('carrier')->first();
        $lines = [$booking->order_no.' numaralı siparişiniz kargoya verildi.'];

        if ($cargo?->tracking_no) {
            $lines[] = trim(($cargo->carrier?->name ?? '').' takip numarası: '.$cargo->tracking_no);
        }

        $this->toCustomer($booking, 'Siparişiniz kargoda', $lines);
    }

    public function invoiceReady(Invoices $invoice): void
    {
        $this->toCustomer($invoice->booking, 'Faturanız hazır', [
            $invoice->booking->order_no.' numaralı siparişinizin faturası '.($invoice->file ? 'ektedir' : 'hazır').'. Sipariş sayfanızdan da açabilirsiniz.',
        ], invoice: $invoice);
    }

    /** Teslim edilemeyen veya geri dönen kargoyu mağaza takip etmelidir. */
    public function cargoProblem(Bookings $booking, string $state, string $detail): void
    {
        $this->toStore("Kargo sorunu: $booking->order_no", ["Kargo durumu: $state.", $detail !== $state ? $detail : ''], 'Siparişi aç', route('admin.reports.sale', $booking->request_id));
    }

    public function cancelled(Bookings $booking): void
    {
        $lines = [$booking->order_no.' numaralı siparişiniz iptal edildi.'];

        if ($booking->paid_at) {
            $lines[] = 'Ödemeniz aynı ödeme yöntemiyle iade edilecektir. Kart iadelerinin hesaba yansıması bankanıza göre birkaç gün sürebilir.';
        }

        $this->toCustomer($booking, 'Siparişiniz iptal edildi', $lines);
        $this->toStore('Sipariş iptal edildi: '.$booking->order_no, ['Sipariş iptal edildi.'], 'Siparişi aç', route('admin.reports.sale', $booking->request_id));
    }

    public function returnRequested(ReturnRequests $return): void
    {
        $booking = $return->booking;
        $this->toCustomer($booking, 'İade talebiniz alındı', [$booking->order_no.' numaralı siparişiniz için iade talebinizi aldık. İnceleyip size döneceğiz.']);
        $this->toStore('Yeni iade talebi: '.$booking->order_no, ['Neden: '.$return->reason, (string) $return->description], 'Talebi aç', route('admin.returns'));
    }

    public function returnUpdated(ReturnRequests $return): void
    {
        $lines = match ($return->status) {
            'approved' => ['İade talebiniz onaylandı.', (string) setting('return_instructions'), (string) $return->admin_note],
            'rejected' => ['İade talebiniz kabul edilmedi.', (string) $return->admin_note],
            default => ['İade ettiğiniz ürünler bize ulaştı ve iadeniz işleme alındı. Kart iadelerinin hesaba yansıması birkaç gün sürebilir.'],
        };

        $this->toCustomer($return->booking, 'İade talebiniz güncellendi', $lines);
    }

    public function message(Messages $message): void
    {
        $this->toStore($message->type === 'partner' ? 'Yeni iş birliği başvurusu' : 'Yeni mesaj', [
            $message->name, $message->email, (string) $message->phone, (string) $message->message,
        ], 'Mesajları aç', route('admin.messages'));
    }

    public function passwordReset(string $email, string $url): void
    {
        $this->send($email, new StoreMail('Şifre sıfırlama', [
            'Yeni şifre belirlemek için düğmeye basın. Bağlantı 60 dakika geçerlidir.',
            'Bu isteği siz yapmadıysanız bu e-postayı dikkate almayın.',
        ], 'Yeni şifre belirle', $url));
    }

    private function toCustomer(Bookings $booking, string $title, array $lines, bool $summary = false, ?Invoices $invoice = null): void
    {
        // Pazaryeri müşterisine bildirimleri pazaryeri gönderir.
        if ($booking->marketplace_id) {
            return;
        }

        $this->send($booking->contact->email, new StoreMail($title, array_filter($lines), 'Siparişi görüntüle', $booking->public_url, $summary ? $booking : null, $invoice));
    }

    private function toStore(string $title, array $lines, string $button, string $url, ?Bookings $booking = null): void
    {
        $this->send(setting('contact_email'), new StoreMail($title, array_filter($lines), $button, $url, $booking));
    }

    private function send(?string $to, StoreMail $mail): void
    {
        if (! $to || ! self::configured()) {
            return;
        }

        // Müşteri e-posta sunucusunu beklemesin diye yanıt gönderildikten sonra çalışır.
        DB::afterCommit(fn () => defer(function () use ($to, $mail) {
            try {
                Mail::to($to)->send($mail);
            } catch (Throwable $e) {
                report($e);
            }
        })->always());
    }

    public static function configured(): bool
    {
        return (bool) setting('smtp_host') || config('mail.default') === 'array';
    }

    /** Panelde "Deneme e-postası gönder". Hata varsa metnini döner. */
    public static function test(string $to): ?string
    {
        try {
            Mail::to($to)->send(new StoreMail('Deneme e-postası', ['E-posta ayarlarınız çalışıyor.']));

            return null;
        } catch (Throwable $e) {
            return $e->getMessage();
        }
    }
}
