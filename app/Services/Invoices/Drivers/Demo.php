<?php

namespace App\Services\Invoices\Drivers;

use App\Models\Invoices;
use App\Services\Invoices\InvoiceDriver;
use App\Services\Invoices\InvoiceException;

/** Hesap açmadan bütün akışı denemek için. Hiçbir yere bilgi gitmez; belgesinde geçersiz olduğu yazar. Yalnızca yerelde seçilebilir. */
class Demo implements InvoiceDriver
{
    public function company(bool $fresh = false): array
    {
        return ['name' => setting('company_title') ?: setting('store_name'), 'tax_no' => '0000000000', 'tax_office' => 'Deneme V.D.', 'address' => (string) setting('contact_address') ?: 'Mağaza adresi'];
    }

    /** 10 haneli vergi numarası olan şirketler e-Fatura kullanıyormuş gibi davranılır. */
    public function taxpayer(string $taxNo): ?string
    {
        return strlen($taxNo) === 10 ? 'urn:mail:defaultpk@example.com' : null;
    }

    public function send(Invoices $invoice): ?string
    {
        return 'DNM'.now()->year.str_pad((string) $invoice->id, 9, '0', STR_PAD_LEFT);
    }

    public function status(Invoices $invoice): ?array
    {
        return $invoice->number ? ['state' => 'issued', 'message' => null, 'number' => $invoice->number] : null;
    }

    public function pdf(Invoices $invoice): ?string
    {
        return null;
    }

    public function cancel(Invoices $invoice): void
    {
        if ($invoice->kind !== 'earchive') {
            throw new InvoiceException('e-Fatura buradan iptal edilemez.');
        }
    }
}
