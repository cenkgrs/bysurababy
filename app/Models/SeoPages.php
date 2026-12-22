<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoPages extends Model
{
    protected $table = 'seo_pages';

    protected $guarded = ['id'];

    /** Metindeki {magaza_adi} gibi alanları mağaza bilgileriyle doldurur. */
    public function getRenderedTextAttribute(): string
    {
        $values = [
            'magaza_adi' => setting('store_name'),
            'unvan' => setting('company_title') ?: setting('store_name'),
            'adres' => setting('contact_address'),
            'telefon' => setting('contact_phone'),
            'eposta' => setting('contact_email'),
            'kep' => setting('company_kep'),
            'vergi' => setting('company_tax'),
            'mersis' => setting('company_mersis'),
            'site' => url('/'),
            'iade_suresi' => setting('return_days'),
            'kargo_ucreti' => money(setting('cargo_price')),
            'kargo_suresi' => setting('cargo_time'),
            'tarih' => $this->updated_at?->format('d.m.Y'),
        ];

        $replace = [];
        foreach ($values as $key => $value) {
            $replace['{'.$key.'}'] = $value ? nl2br(e($value)) : '-';
        }

        return strtr((string) $this->text, $replace);
    }
}
