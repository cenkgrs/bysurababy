<?php

use App\Services\Cargo\Drivers;

/*
| Kargo firmalarının takip servisleri. Bilgiler panelden (Kargo Firmaları) girilir ve şifreli saklanır.
| Yeni firma eklemek için CargoDriver sınıfını yazıp buraya bir satır eklemek yeterlidir.
|
| fields: alan => [etiket, gizli mi]
*/

return [

    // Aynı kargo en sık bu aralıkla (dakika) sorulur.
    'interval' => 30,

    // Bu kadar günden eski gönderiler artık sorulmaz.
    'max_days' => 45,

    'drivers' => [
        'yurtici' => [
            'label' => 'Yurtiçi Kargo',
            'class' => Drivers\Yurtici::class,
            'fields' => ['username' => ['Web servis kullanıcı adı', false], 'password' => ['Web servis şifresi', true]],
            'help' => 'Bilgileri Yurtiçi Kargo müşteri temsilcinizden "web servis entegrasyonu" için isteyin. Takip no alanına gönderinin kargo anahtarını yazın; kargo anahtarı olarak sipariş numarasını kullanıyorsanız o da bulunur.',
        ],
        'aras' => [
            'label' => 'Aras Kargo',
            'class' => Drivers\Aras::class,
            'fields' => ['username' => ['XML servisi kullanıcı adı', false], 'password' => ['XML servisi şifresi', true], 'customer_code' => ['Müşteri kodu', false]],
            'help' => 'Aras Kargo müşteri panelinde (esasweb) XML servisleri bölümünden kullanıcı oluşturun.',
        ],
        'surat' => [
            'label' => 'Sürat Kargo',
            'class' => Drivers\Surat::class,
            'fields' => ['customer_code' => ['Cari kodu', false], 'password' => ['Web servis şifresi', true]],
            'help' => 'Sürat Kargo gönderiyi mağazanın sipariş kodu ile bulur. Takip no alanına gönderirken verdiğiniz kodu yazın; sipariş numarasını kullanıyorsanız o da bulunur.',
        ],
        'ptt' => [
            'label' => 'PTT Kargo',
            'class' => Drivers\Ptt::class,
            'fields' => ['customer_code' => ['Müşteri no', false], 'password' => ['Web servis şifresi', true]],
            'help' => 'Takip no alanına PTT barkod numarasını yazın.',
        ],
        'mng' => [
            'label' => 'DHL eCommerce (MNG)',
            'class' => Drivers\Mng::class,
            'fields' => ['client_id' => ['Client ID', false], 'client_secret' => ['Client secret', true], 'customer_code' => ['Müşteri no', false], 'password' => ['Şifre', true]],
            'help' => 'Client ID ve secret geliştirici portalında açılan uygulamadan, müşteri no ve şifre sözleşmenizden gelir. Uygulamada "Identity" ve "Standard Query" servisleri açık olmalı.',
        ],
        'hepsijet' => [
            'label' => 'HepsiJet',
            'class' => Drivers\HepsiJet::class,
            'fields' => ['username' => ['Kullanıcı adı', false], 'password' => ['Şifre', true]],
            'help' => 'Takip no alanına gönderiyi oluştururken verilen teslimat numarasını yazın.',
        ],
        'deneme' => [
            'label' => 'Deneme (örnek hareketler)',
            'class' => Drivers\Demo::class,
            'fields' => [],
            'help' => 'Yalnızca kendi bilgisayarınızda çalışır. Kargoya verdikten sonra her dakika yeni bir hareket gelir, dördüncü dakikada teslim edilir.',
        ],
    ],

    // Müşteriye gösterilen sade durumlar.
    'states' => [
        'created' => 'Kargo kaydı oluşturuldu',
        'transit' => 'Yolda',
        'delivery' => 'Dağıtıma çıktı',
        'delivered' => 'Teslim edildi',
        'failed' => 'Teslim edilemedi',
        'returned' => 'Göndericiye dönüyor',
        'cancelled' => 'Gönderi iptal edildi',
    ],
];
