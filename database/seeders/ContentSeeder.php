<?php

namespace Database\Seeders;

use App\Models\Carriers;
use App\Models\SeoPages;
use Illuminate\Database\Seeder;

/** Her mağazada bulunması gereken sayfalar ve kargo firmaları. Var olan kaydın üzerine yazmaz. */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            'vision' => 'Vizyonumuz',
            'mission' => 'Misyonumuz',
            'sss' => 'Sıkça Sorulan Sorular',
            'contact' => 'İletişim',
            'on-bilgilendirme-formu' => 'Ön Bilgilendirme Formu',
            'mesafeli-satis-sozlesmesi' => 'Mesafeli Satış Sözleşmesi',
            'iptal-ve-iade' => 'İptal ve İade Koşulları',
            'gizlilik-ve-kvkk' => 'Gizlilik ve KVKK Aydınlatma Metni',
            'cerez-politikasi' => 'Çerez Politikası',
        ];

        foreach ($pages as $slug => $title) {
            SeoPages::firstOrCreate(['slug' => $slug], ['title' => $title, 'text' => trim(file_get_contents(__DIR__."/pages/$slug.html"))]);
        }

        $carriers = [
            'Yurtiçi Kargo' => ['yurtici', 'https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code={no}'],
            'Aras Kargo' => ['aras', 'https://kargotakip.araskargo.com.tr/mainpage.aspx?code={no}'],
            'Sürat Kargo' => ['surat', 'https://www.suratkargo.com.tr/KargoTakip/?kargotakipno={no}'],
            'PTT Kargo' => ['ptt', 'https://gonderitakip.ptt.gov.tr/Track/Verify?q={no}'],
            'DHL eCommerce (MNG)' => ['mng', 'https://kargotakip.dhlecommerce.com.tr/?takipNo={no}'],
            'HepsiJet' => ['hepsijet', 'https://www.hepsijet.com/gonderi-takibi/{no}'],
        ];

        foreach ($carriers as $name => [$driver, $url]) {
            Carriers::firstOrCreate(['name' => $name], ['driver' => $driver, 'tracking_url' => $url]);
        }
    }
}
