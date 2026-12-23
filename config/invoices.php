<?php

use App\Services\Invoices\Drivers;

/*
| E-fatura entegratörleri. Bilgiler panelden (Ayarlar > Fatura) girilir.
| Yeni entegratör için InvoiceDriver sınıfını yazıp buraya, ayarları için config/store.php dosyasına eklemek yeterlidir.
*/

return [

    'drivers' => [
        'nilvera' => Drivers\Nilvera::class,
        'deneme' => Drivers\Demo::class,
    ],

    // e-Arşiv faturanın alıcıya ulaşmasından sonra iptal edilebildiği gün sayısı.
    'cancel_days' => 8,

    // Kimlik numarası istenmeyen nihai tüketici için faturaya yazılan numara.
    'consumer_tax_no' => '11111111111',

    // İnternet satışında taşıyanın unvanı ve vergi numarası faturada yazar: firma adında geçen sözcük => [unvan, vergi no].
    // Kargo Firmaları sayfasında girilen bilgi bunların önüne geçer.
    'carriers' => [
        'yurtiçi' => ['Yurtiçi Kargo Servisi A.Ş.', '9860008925'],
        'aras' => ['Aras Kargo Yurt İçi Yurt Dışı Taşımacılık A.Ş.', '0720039666'],
        'mng' => ['MNG Kargo Yurtiçi ve Yurtdışı Taşımacılık A.Ş.', '6080712084'],
        'dhl ecommerce' => ['MNG Kargo Yurtiçi ve Yurtdışı Taşımacılık A.Ş.', '6080712084'],
        'sürat' => ['Port Kargo ve Lojistik A.Ş.', '7321640262'],
        'ptt' => ['Posta ve Telgraf Teşkilatı A.Ş.', '7320068060'],
        'hepsijet' => ['D Fast Dağıtım Hizmetleri ve Lojistik A.Ş.', '2650701090'],
        'trendyol express' => ['Trendyol Lojistik A.Ş.', '8590921777'],
        'kolay gelsin' => ['Kolay Gelsin Dağıtım Hizmetleri A.Ş.', '2910804196'],
        'horoz' => ['Horoz Lojistik Kargo Hizmetleri ve Ticaret A.Ş.', '4630097122'],
        'deneme' => ['Deneme Kargo', '0000000000'],
    ],
];
