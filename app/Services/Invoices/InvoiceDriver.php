<?php

namespace App\Services\Invoices;

use App\Models\Invoices;

/** Entegratörün kendi diliyle konuşan katman. Bütün yöntemler sorun olduğunda InvoiceException atar. */
interface InvoiceDriver
{
    /**
     * Hesabın sahibi olan şirket.
     *
     * @param  bool  $fresh  saklanan bilgi yerine entegratöre sorulsun
     * @return array{name:string,tax_no:string,tax_office:string,address:string}
     */
    public function company(bool $fresh = false): array;

    /** Alıcı e-Fatura kullanıyorsa posta kutusu etiketi, kullanmıyorsa null. */
    public function taxpayer(string $taxNo): ?string;

    /** Faturayı gönderir ve numarasını döner. Aynı ETTN ikinci kez gönderilirse yeni fatura oluşmamalıdır. */
    public function send(Invoices $invoice): ?string;

    /** @return array{state:string,message:?string,number:?string}|null state: waiting, issued, failed, cancelled; entegratörde yoksa null */
    public function status(Invoices $invoice): ?array;

    /** PDF içeriği; dosya üretmeyen sürücüde null. */
    public function pdf(Invoices $invoice): ?string;

    public function cancel(Invoices $invoice): void;
}
