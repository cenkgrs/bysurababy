<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoPages extends Model
{
    protected $table = 'seo_pages';

    protected $guarded = ['id'];

    public const CONTRACTS = ['on-bilgilendirme-formu', 'mesafeli-satis-sozlesmesi', 'iptal-ve-iade', 'gizlilik-ve-kvkk', 'cerez-politikasi'];

    private const ICONS = [
        'vision' => 'mdi-eye-outline', 'mission' => 'mdi-flag-outline', 'sss' => 'mdi-help-circle-outline',
        'on-bilgilendirme-formu' => 'mdi-information-outline', 'mesafeli-satis-sozlesmesi' => 'mdi-file-document-outline',
        'iptal-ve-iade' => 'mdi-keyboard-return', 'gizlilik-ve-kvkk' => 'mdi-lock-outline', 'cerez-politikasi' => 'mdi-cookie',
    ];

    private const LABELS = ['adres' => 'Adres', 'telefon' => 'Telefon', 'eposta' => 'E-posta', 'kep' => 'KEP', 'vergi' => 'Vergi dairesi / no', 'mersis' => 'MERSİS'];

    public function getIconAttribute(): string
    {
        return self::ICONS[$this->slug] ?? 'mdi-file-document-outline';
    }

    /** Metinde kullanılan ama mağaza ayarlarında boş olan bilgilerin adları. */
    public function getMissingFieldsAttribute(): array
    {
        $values = $this->values();

        return array_values(array_filter(self::LABELS, fn ($key) => ! $values[$key] && str_contains((string) $this->text, '{'.$key.'}'), ARRAY_FILTER_USE_KEY));
    }

    private function values(): array
    {
        return [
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
    }

    /** Metindeki {magaza_adi} gibi alanları mağaza bilgileriyle doldurur; boş bilgilerin satırı gösterilmez. */
    public function getRenderedTextAttribute(): string
    {
        $values = $this->values();
        $empty = fn ($key) => array_key_exists($key, $values) && ! $values[$key];

        // Yalnızca "Ad: {alan}" satırlarından oluşan paragraf tabloya çevrilir.
        $text = preg_replace_callback('~<p>((?:[^<>:{}]+:\s*\{\w+\}\s*(?:<br\s*/?>)?\s*)+)</p>~u', function ($m) use ($empty) {
            preg_match_all('~([^<>:{}]+):\s*\{(\w+)\}~u', $m[1], $lines, PREG_SET_ORDER);
            $rows = array_map(fn ($l) => '<dt>'.trim($l[1]).'</dt><dd>{'.$l[2].'}</dd>', array_filter($lines, fn ($l) => ! $empty($l[2])));

            return $rows ? '<dl class="facts">'.implode('', $rows).'</dl>' : '';
        }, (string) $this->text);
        $text = preg_replace_callback('~\s*\(\{(\w+)\}\)~', fn ($m) => $empty($m[1]) ? '' : $m[0], $text);

        $replace = [];
        foreach ($values as $key => $value) {
            $replace['{'.$key.'}'] = $value ? nl2br(e($value)) : '-';
        }

        return strtr($text, $replace);
    }
}
