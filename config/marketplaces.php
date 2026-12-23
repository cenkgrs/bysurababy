<?php

use App\Services\Marketplaces\Drivers;

/*
| Pazaryerleri. Bilgiler panelden (Pazaryerleri) girilir ve şifreli saklanır.
| Yeni pazaryeri eklemek için MarketplaceDriver sınıfını yazıp buraya bir satır eklemek yeterlidir.
|
| fields: alan => [etiket, gizli mi]
| options: alan => [etiket, açıklama, varsayılan, doğrulama kuralı]
*/

$options = [
    'brand' => ['Varsayılan marka', 'Markası yazılmamış ürünler bu markayla gönderilir. Marka pazaryerinde kayıtlı olmalı.', '', 'nullable|string|max:100'],
    'markup' => ['Fiyat farkı (%)', 'Pazaryeri fiyatı mağaza fiyatından bu kadar yüksek gider. Komisyonu karşılamak için kullanılır.', 0, 'required|numeric|min:-90|max:500'],
    'reserve' => ['Ayrılan stok', 'Bu kadar adet pazaryerine bildirilmez, mağazaya kalır.', 0, 'required|integer|min:0|max:1000'],
    'vat_rate' => ['Varsayılan KDV (%)', 'KDV oranı yazılmamış ürünler için: 0, 1, 10 veya 20.', 10, 'required|in:0,1,10,20'],
];

return [

    // Eşitleme aralığı (dakika).
    'interval' => 5,

    'drivers' => [
        'trendyol' => [
            'label' => 'Trendyol',
            'site' => 'https://www.trendyol.com',
            'class' => Drivers\Trendyol::class,
            'fields' => ['seller_id' => ['Satıcı ID (Cari ID)', false], 'api_key' => ['API Key', false], 'api_secret' => ['API Secret', true]],
            'help' => 'Trendyol Satıcı Paneli\'nde sağ üstten Hesap Bilgilerim, Entegrasyon Bilgileri bölümünü açın. Üç bilgi de orada yazar.',
            'options' => $options + [
                'desi' => ['Varsayılan desi', 'Kargo ücretini belirler.', 1, 'required|numeric|min:0.1|max:500'],
            ],
        ],
        'n11' => [
            'label' => 'N11',
            'site' => 'https://www.n11.com',
            'class' => Drivers\N11::class,
            'fields' => ['app_key' => ['API Anahtarı (App Key)', false], 'app_secret' => ['API Şifresi (App Secret)', true]],
            'help' => 'N11 Mağaza Yönetimi\'nde Hesabım, API Hesapları bölümünden yeni hesap oluşturun.',
            'options' => $options + [
                'shipment_template' => ['Teslimat şablonu', 'N11 Mağaza Yönetimi\'ndeki teslimat şablonunun adı, aynen yazın.', '', 'required|string|max:100'],
                'preparing_day' => ['Hazırlık süresi (gün)', '', 3, 'required|integer|min:1|max:30'],
            ],
        ],
        'deneme' => [
            'label' => 'Deneme Pazaryeri',
            'class' => Drivers\Demo::class,
            'fields' => [],
            'help' => 'Yalnızca kendi bilgisayarınızda çalışır, satıcı hesabı istemez. Ürün gönderme, stok ve fiyat eşitleme, sipariş ve iade akışını denemek içindir.',
            'options' => $options,
        ],
    ],

    // İlan durumları: [etiket, rozet rengi]
    'states' => [
        'new' => ['Gönderilecek', 'secondary'],
        'sent' => ['Gönderildi', 'info'],
        'pending' => ['Onay bekliyor', 'warning'],
        'active' => ['Satışta', 'success'],
        'closed' => ['Kapalı', 'dark'],
        'rejected' => ['Reddedildi', 'danger'],
        'error' => ['Eksik bilgi', 'danger'],
    ],
];
