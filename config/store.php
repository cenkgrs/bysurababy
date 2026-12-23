<?php

/*
| Mağazaya özel her şey burada tanımlanır ve panelden (Ayarlar) düzenlenir.
| Yeni bir ayar eklemek için ilgili gruba bir satır eklemek yeterlidir; form ve doğrulama buradan üretilir.
|
| Alan: tip, etiket, varsayılan, yardım metni. secret => true olan değerler veritabanında şifreli saklanır.
*/

return [

    'groups' => [

        'genel' => [
            'title' => 'Mağaza Bilgileri',
            'icon' => 'mdi-store',
            'intro' => 'Bu bilgiler sitenin her yerinde, e-postalarda ve yasal sayfalarda kullanılır.',
            'sections' => [
                'Mağaza' => [
                    'store_name' => ['type' => 'text', 'label' => 'Mağaza adı', 'default' => 'Mağazam', 'rules' => 'required|string|max:60'],
                    'store_slogan' => ['type' => 'text', 'label' => 'Slogan (tarayıcı başlığı)', 'default' => 'En iyi ürünler burada'],
                    'store_description' => ['type' => 'textarea', 'label' => 'Kısa tanıtım', 'default' => '', 'help' => 'Arama sonuçlarında ve paylaşımlarda görünür.', 'rules' => 'nullable|string|max:300'],
                ],
                'İletişim' => [
                    'contact_email' => ['type' => 'email', 'label' => 'E-posta', 'help' => 'Yeni sipariş ve mesaj bildirimleri de bu adrese gelir.'],
                    'contact_phone' => ['type' => 'text', 'label' => 'Telefon'],
                    'whatsapp' => ['type' => 'text', 'label' => 'WhatsApp numarası', 'help' => 'Ülke koduyla, ör. 905xxxxxxxxx. Boşsa düğme görünmez.'],
                    'contact_address' => ['type' => 'textarea', 'label' => 'Adres'],
                    'working_hours' => ['type' => 'text', 'label' => 'Çalışma saatleri'],
                ],
                'Şirket (yasal sayfalar için)' => [
                    'company_title' => ['type' => 'text', 'label' => 'Ticari unvan'],
                    'company_tax' => ['type' => 'text', 'label' => 'Vergi dairesi / no'],
                    'company_mersis' => ['type' => 'text', 'label' => 'MERSİS no'],
                    'company_kep' => ['type' => 'text', 'label' => 'KEP adresi'],
                ],
                'Sosyal medya' => [
                    'social_facebook' => ['type' => 'url', 'label' => 'Facebook adresi'],
                    'social_instagram' => ['type' => 'url', 'label' => 'Instagram adresi'],
                    'social_twitter' => ['type' => 'url', 'label' => 'X (Twitter) adresi'],
                    'social_youtube' => ['type' => 'url', 'label' => 'YouTube adresi'],
                ],
            ],
        ],

        'gorunum' => [
            'title' => 'Görünüm',
            'icon' => 'mdi-palette',
            'intro' => 'Hazır bir palet seçin veya renkleri tek tek belirleyin. Değişiklik kaydedildiği anda siteye yansır.',
            'sections' => [
                'Logo' => [
                    'logo' => ['type' => 'image', 'label' => 'Logo', 'help' => 'Yatay, şeffaf PNG veya WebP önerilir (ör. 550x100). Yüklenmezse mağaza adı logo olarak yazılır.'],
                    'favicon' => ['type' => 'image', 'label' => 'Tarayıcı simgesi', 'help' => 'Kare PNG, ör. 64x64.'],
                    'share_image' => ['type' => 'image', 'label' => 'Paylaşım görseli', 'help' => 'Bağlantı sosyal medyada paylaşıldığında çıkar (1200x630).'],
                ],
                'Renkler' => [
                    'color_primary' => ['type' => 'color', 'label' => 'Ana renk', 'default' => '#1d4f91', 'help' => 'Düğmeler, başlıklar, fiyatlar'],
                    'color_secondary' => ['type' => 'color', 'label' => 'İkinci renk', 'default' => '#f59e0b', 'help' => 'Simgeler ve küçük vurgular'],
                    'color_accent' => ['type' => 'color', 'label' => 'Vurgu rengi', 'default' => '#d9480f', 'help' => 'İndirim etiketi, sepet sayısı, üçüncü bilgi kutusu'],
                    'color_dark' => ['type' => 'color', 'label' => 'Koyu renk', 'default' => '#14233a', 'help' => 'Üst şerit, kayan yazı, birinci bilgi kutusu'],
                ],
            ],
        ],

        'anasayfa' => [
            'title' => 'Ana Sayfa',
            'icon' => 'mdi-home-variant',
            'intro' => 'Ana sayfada hangi bölümlerin görüneceğini seçin. Görseller için Bannerlar sayfasını kullanın.',
            'sections' => [
                'Bölümler' => [
                    'home_banners' => ['type' => 'bool', 'label' => 'Üst banner alanı (kaydırmalı)', 'default' => '1'],
                    'home_categories' => ['type' => 'bool', 'label' => 'Kategori yuvarlakları', 'default' => '1'],
                    'home_last' => ['type' => 'bool', 'label' => 'En son eklenen ürünler', 'default' => '1'],
                    'home_popular' => ['type' => 'bool', 'label' => 'En çok satan ürünler', 'default' => '1'],
                    'home_stickers' => ['type' => 'bool', 'label' => 'Bilgi kutuları', 'default' => '1'],
                    'home_marquee' => ['type' => 'bool', 'label' => 'Kayan yazı', 'default' => '1'],
                    'home_double_banner' => ['type' => 'bool', 'label' => 'İkili banner alanı', 'default' => '1'],
                    'home_triple_banner' => ['type' => 'bool', 'label' => 'Üçlü banner alanı', 'default' => '1'],
                    'home_middle_banner' => ['type' => 'bool', 'label' => 'Geniş banner alanı', 'default' => '1'],
                    'home_blogs' => ['type' => 'bool', 'label' => 'Blog yazıları', 'default' => '1'],
                ],
                'Kayan yazı' => [
                    'marquee_text' => ['type' => 'textarea', 'label' => 'Yazılar', 'default' => "Yeni sezon ürünleri\n{limit} TL ve üzeri ücretsiz kargo\nGüvenli ödeme\nKolay iade", 'help' => 'Her satıra bir yazı. {limit} yerine kargo ayarındaki tutar yazılır.'],
                ],
                'Bilgi kutuları' => [
                    'sticker_1' => ['type' => 'text', 'label' => '1. kutu', 'default' => '{limit} TL ve Üzeri Ücretsiz Kargo', 'help' => '{limit} yerine kargo ayarındaki tutar yazılır.'],
                    'sticker_1_icon' => ['type' => 'icon', 'label' => '1. kutu simgesi', 'default' => 'fa-truck'],
                    'sticker_2' => ['type' => 'text', 'label' => '2. kutu', 'default' => 'Güvenli Ödeme'],
                    'sticker_2_icon' => ['type' => 'icon', 'label' => '2. kutu simgesi', 'default' => 'fa-lock'],
                    'sticker_3' => ['type' => 'text', 'label' => '3. kutu', 'default' => 'Kolay İade'],
                    'sticker_3_icon' => ['type' => 'icon', 'label' => '3. kutu simgesi', 'default' => 'fa-refresh'],
                ],
                'Ürün özellikleri' => [
                    'size_label' => ['type' => 'text', 'label' => 'Beden alanının adı', 'default' => 'Beden', 'help' => 'Ör. Beden, Yaş Grubu, Numara, Boyut.', 'rules' => 'required|string|max:30'],
                    'show_gender' => ['type' => 'bool', 'label' => 'Cinsiyet alanı ve filtresi kullanılsın', 'default' => '1'],
                    'show_stock' => ['type' => 'bool', 'label' => 'Az kalan ürünlerde stok uyarısı göster', 'default' => '1'],
                ],
            ],
        ],

        'odeme' => [
            'title' => 'Ödeme',
            'icon' => 'mdi-credit-card-outline',
            'intro' => 'Kullanılacak ödeme yöntemlerini açın ve bilgilerini girin. Bilgisi eksik olan yöntem müşteriye gösterilmez.',
            'sections' => [
                'iyzico (kredi / banka kartı)' => [
                    'iyzico_enabled' => ['type' => 'bool', 'label' => 'iyzico ile kart ödemesi', 'default' => '1'],
                    'iyzico_mode' => ['type' => 'select', 'label' => 'Çalışma modu', 'default' => 'live', 'options' => ['live' => 'Canlı', 'sandbox' => 'Test (sandbox)'], 'help' => 'Test anahtarları yalnızca test modunda çalışır.'],
                    'iyzico_api_key' => ['type' => 'password', 'label' => 'API anahtarı', 'secret' => true, 'help' => 'iyzico paneli > Ayarlar > API Anahtarları'],
                    'iyzico_secret_key' => ['type' => 'password', 'label' => 'Güvenlik anahtarı', 'secret' => true],
                    'iyzico_installments' => ['type' => 'select', 'label' => 'En fazla taksit', 'default' => '1', 'options' => ['1' => 'Tek çekim', '3' => '3 taksit', '6' => '6 taksit', '9' => '9 taksit', '12' => '12 taksit']],
                ],
                'Havale / EFT' => [
                    'bank_enabled' => ['type' => 'bool', 'label' => 'Havale / EFT ile ödeme', 'default' => '1'],
                    'bank_accounts' => ['type' => 'textarea', 'label' => 'Banka hesapları', 'help' => 'Her satıra bir hesap: Banka - Hesap sahibi - IBAN'],
                ],
                'Kapıda ödeme' => [
                    'cod_enabled' => ['type' => 'bool', 'label' => 'Kapıda ödeme', 'default' => '0'],
                    'cod_fee' => ['type' => 'money', 'label' => 'Hizmet bedeli (TL)', 'default' => '0'],
                    'cod_limit' => ['type' => 'money', 'label' => 'En yüksek sipariş tutarı (TL)', 'default' => '0', 'help' => '0 ise sınır yoktur.'],
                ],
            ],
        ],

        'kargo' => [
            'title' => 'Kargo ve İade',
            'icon' => 'mdi-truck-outline',
            'intro' => 'Kargo ücreti ve iade kuralları. Kargo firmalarını ve takip bağlantılarını Kargo Firmaları sayfasından yönetin.',
            'sections' => [
                'Kargo' => [
                    'cargo_price' => ['type' => 'money', 'label' => 'Kargo ücreti (TL)', 'default' => '79.90'],
                    'cargo_free_limit' => ['type' => 'money', 'label' => 'Ücretsiz kargo alt sınırı (TL)', 'default' => '1000', 'help' => 'Bu tutar ve üzeri ücretsizdir. 0 ise ücretsiz kargo yoktur.'],
                    'cargo_time' => ['type' => 'text', 'label' => 'Kargoya veriliş süresi', 'default' => '1-3 iş günü'],
                    'cargo_auto_deliver' => ['type' => 'bool', 'label' => 'Kargo firması teslim edildi bildirince sipariş de teslim edildi olsun', 'default' => '1'],
                ],
                'İade' => [
                    'return_days' => ['type' => 'number', 'label' => 'İade süresi (gün)', 'default' => '14', 'rules' => 'required|integer|min:14|max:365', 'help' => 'Mesafeli satışta yasal süre 14 günden az olamaz.'],
                    'return_instructions' => ['type' => 'textarea', 'label' => 'İade talimatı', 'default' => 'Ürünü faturasıyla birlikte, kullanılmamış ve ambalajı zarar görmemiş şekilde mağaza adresimize gönderin.', 'help' => 'İade onaylandığında müşteriye gönderilir.'],
                ],
            ],
        ],

        'fatura' => [
            'title' => 'Fatura',
            'icon' => 'mdi-receipt',
            'intro' => 'e-Arşiv ve e-Fatura siparişten kesilir. Entegratör hesabınız yoksa faturayı sipariş sayfasından PDF olarak da yükleyebilirsiniz.',
            'sections' => [
                'Fatura kesme' => [
                    'invoice_driver' => ['type' => 'select', 'label' => 'Entegratör', 'default' => 'none', 'options' => ['none' => 'Yok, faturayı kendim yüklerim', 'nilvera' => 'Nilvera', 'deneme' => 'Deneme (geçersiz örnek belge)'], 'local' => ['deneme']],
                    'invoice_auto' => ['type' => 'select', 'label' => 'Ne zaman kesilsin?', 'default' => 'manual', 'options' => ['manual' => 'Ben kesince', 'ship' => 'Sipariş kargoya verilince'], 'help' => 'Pazaryeri siparişinde "Hazırlanıyor" yapılınca kesilir.'],
                    'invoice_vat' => ['type' => 'select', 'label' => 'KDV oranı yazılmamış ürünler', 'default' => 'none', 'options' => ['none' => 'Fatura kesilmesin, uyar', '20' => '%20', '10' => '%10', '1' => '%1'], 'help' => 'Ürünün kendi oranı ürün sayfasından veya Excel ile girilir.'],
                    'invoice_service_vat' => ['type' => 'select', 'label' => 'Kargo ve hizmet bedeli KDV', 'default' => '20', 'options' => ['20' => '%20', '10' => '%10', '1' => '%1']],
                    'invoice_note' => ['type' => 'text', 'label' => 'Faturaya eklenecek not'],
                    'invoice_mail' => ['type' => 'bool', 'label' => 'Faturayı müşteriye e-posta ile gönder', 'default' => '1', 'help' => 'Müşteri faturasını sipariş sayfasında her durumda görür.'],
                    'invoice_auto_cancel' => ['type' => 'bool', 'label' => 'Kargoya verilmeden iptal edilen siparişin e-Arşiv faturasını da iptal et', 'default' => '1', 'help' => 'Şirkete kesilen faturada alıcının onayı gerektiği için size bırakılır.'],
                ],
                'Nilvera' => [
                    'nilvera_mode' => ['type' => 'select', 'label' => 'Çalışma modu', 'default' => 'live', 'options' => ['live' => 'Canlı', 'test' => 'Test'], 'help' => 'Test anahtarı yalnızca test modunda çalışır.'],
                    'nilvera_api_key' => ['type' => 'password', 'label' => 'API anahtarı', 'secret' => true, 'help' => 'Nilvera Portal > API Tanımları > Yeni Anahtar. Anahtar bir kez gösterilir.'],
                    'nilvera_earchive_series' => ['type' => 'text', 'label' => 'e-Arşiv serisi', 'rules' => 'nullable|regex:/^[A-Za-z0-9]{3}$/', 'help' => 'Üç karakter. Boşsa hesabın varsayılan serisi.'],
                    'nilvera_einvoice_series' => ['type' => 'text', 'label' => 'e-Fatura serisi', 'rules' => 'nullable|regex:/^[A-Za-z0-9]{3}$/', 'help' => 'Üç karakter. Boşsa hesabın varsayılan serisi.'],
                ],
            ],
        ],

        'eposta' => [
            'title' => 'E-posta',
            'icon' => 'mdi-email-outline',
            'intro' => 'Sipariş, kargo ve şifre e-postalarının gönderileceği hesap. Bilgiler hosting veya e-posta sağlayıcınızdan alınır.',
            'sections' => [
                'SMTP' => [
                    'smtp_host' => ['type' => 'text', 'label' => 'Sunucu', 'help' => 'Ör. mail.alanadiniz.com. Boşsa e-posta gönderilmez.'],
                    'smtp_port' => ['type' => 'number', 'label' => 'Port', 'default' => '587', 'rules' => 'required|integer|min:1|max:65535'],
                    'smtp_username' => ['type' => 'text', 'label' => 'Kullanıcı adı'],
                    'smtp_password' => ['type' => 'password', 'label' => 'Şifre', 'secret' => true],
                    'smtp_from' => ['type' => 'email', 'label' => 'Gönderen adresi', 'help' => 'Boşsa kullanıcı adı kullanılır.'],
                ],
            ],
        ],

        'analitik' => [
            'title' => 'Analitik ve Kodlar',
            'icon' => 'mdi-google-analytics',
            'intro' => 'Panelin kendi istatistikleri ek ayar gerektirmez. Reklam ve ölçüm hesaplarını bağlamak için kimlikleri girin.',
            'sections' => [
                'Google' => [
                    'ga4_id' => ['type' => 'text', 'label' => 'Google Analytics ölçüm kimliği', 'help' => 'G- ile başlar.', 'rules' => 'nullable|regex:/^G-[A-Z0-9]+$/'],
                    'gtm_id' => ['type' => 'text', 'label' => 'Google Tag Manager kimliği', 'help' => 'GTM- ile başlar.', 'rules' => 'nullable|regex:/^GTM-[A-Z0-9]+$/'],
                    'google_verification' => ['type' => 'text', 'label' => 'Search Console doğrulama kodu', 'rules' => 'nullable|regex:/^[\w\-]+$/'],
                ],
                'Meta' => [
                    'meta_pixel_id' => ['type' => 'text', 'label' => 'Meta (Facebook) Pixel kimliği', 'rules' => 'nullable|digits_between:5,20'],
                ],
                'Özel kod' => [
                    'custom_head' => ['type' => 'code', 'label' => '<head> içine eklenecek kod', 'help' => 'Canlı destek, reklam vb. Çerez onayından bağımsız çalışır; yalnızca güvendiğiniz kodu ekleyin.'],
                ],
            ],
        ],
    ],

    // Hazır renk paletleri: [ana, ikinci, vurgu, koyu]
    'palettes' => [
        'Mavi' => ['#1d4f91', '#f59e0b', '#d9480f', '#14233a'],
        'Gül' => ['#cd5b7c', '#21e5c7', '#0bd3bc', '#000000'],
        'Lacivert' => ['#1f3a5f', '#f2a541', '#d9822b', '#0f1c2e'],
        'Orman' => ['#2f6b4f', '#e0a458', '#b5651d', '#1c2b24'],
        'Kiremit' => ['#b5482f', '#3a7d7c', '#2c5f5e', '#2b1d18'],
        'Mor' => ['#6b4fa0', '#f0a6ca', '#c4568f', '#241a38'],
        'Okyanus' => ['#0b7189', '#ff9f6b', '#e4683a', '#0a2a33'],
        'Kahve' => ['#7b5544', '#c9a66b', '#a07a3c', '#2c1e18'],
        'Bordo' => ['#7d1f3a', '#d4a24c', '#b07d26', '#2a0b14'],
        'Zümrüt' => ['#04756f', '#f26b5e', '#c94a3d', '#012a28'],
        'Siyah' => ['#222222', '#b8860b', '#8a6508', '#000000'],
    ],

    // Ürün renkleri: anahtar veritabanında tutulur.
    'colors' => [
        'white' => ['Beyaz', '#ffffff'],
        'black' => ['Siyah', '#000000'],
        'gray' => ['Gri', '#808080'],
        'beige' => ['Bej', '#f5f5dc'],
        'brown' => ['Kahverengi', '#7b4b2a'],
        'red' => ['Kırmızı', '#e91414'],
        'bordeaux' => ['Bordo', '#7a1230'],
        'pink' => ['Pembe', '#ffc0cb'],
        'orange' => ['Turuncu', '#e39a71'],
        'yellow' => ['Sarı', '#f6d043'],
        'green' => ['Yeşil', '#008000'],
        'mint' => ['Mint', '#a8dcc5'],
        'turquoise' => ['Turkuaz', '#1ef7de'],
        'blue' => ['Mavi', '#00beff'],
        'navy' => ['Lacivert', '#1b2a52'],
        'purple' => ['Mor', '#800080'],
        'lilac' => ['Lila', '#c8a2d8'],
        'gold' => ['Altın', '#d4af37'],
        'silver' => ['Gümüş', '#c0c0c0'],
        'multi' => ['Çok renkli', 'conic-gradient(#e91414,#f6d043,#008000,#00beff,#800080,#e91414)'],
    ],

    'icons' => [
        'fa-truck' => 'Kargo', 'fa-lock' => 'Kilit', 'fa-refresh' => 'İade', 'fa-gift' => 'Hediye',
        'fa-credit-card' => 'Kart', 'fa-phone' => 'Telefon', 'fa-star' => 'Yıldız', 'fa-heart' => 'Kalp',
        'fa-leaf' => 'Yaprak', 'fa-check' => 'Onay', 'fa-clock-o' => 'Saat', 'fa-tags' => 'Etiket',
    ],

    'return_reasons' => [
        'Beden / ölçü uymadı', 'Beklediğim gibi değil', 'Kusurlu veya hasarlı', 'Yanlış ürün gönderildi', 'Vazgeçtim', 'Diğer',
    ],

    // Kart ödemesi bu süre içinde tamamlanmazsa ayrılan stok serbest kalır (dakika).
    'payment_timeout' => 45,

    // iyzico anahtarı yokken örnek kart ve 3D ekranı. Boşsa yalnızca yerel bilgisayarda açılır; yayındaki tanıtım sitesi için true yapılabilir.
    'demo_payment' => env('DEMO_PAYMENT'),

    'iyzico' => [
        'live' => 'https://api.iyzipay.com',
        'sandbox' => 'https://sandbox-api.iyzipay.com',
    ],
];
