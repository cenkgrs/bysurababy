# E-ticaret mağazası

Her müşteriye ayrı kopya olarak teslim edilen, Laravel 12 tabanlı tek mağazalı e-ticaret sitesi. Mağaza adı, logo, renkler, bannerlar, ödeme, kargo, e-posta ve analitik ayarları yönetim panelinden girilir; kod değiştirmek gerekmez.

## Gereksinimler

- PHP 8.2 veya üstü (pdo_mysql, curl, mbstring, fileinfo, gd, openssl, zip, xmlreader)
- MySQL 8 / MariaDB 10.4 veya üstü
- Apache (mod_rewrite) ya da Nginx; site kökü `public` klasörüdür

## Müşteriye teslim

1. Paketi hazırlayın:
   ```bash
   composer install --no-dev -o
   php artisan store:package        # dist/magaza-TARİH.zip
   php artisan store:sample-reviews # yalnızca yerelde: örnek değerlendirme ekler, --delete ile siler
   php artisan store:sample-brand   # yalnızca yerelde: örnek ad ve logo koyar, --delete ile kaldırır
   ```
2. Zip'i müşterinin sunucusunda açın, alan adını `public` klasörüne yönlendirin, boş bir veritabanı oluşturun.
3. `storage`, `bootstrap/cache`, `public/uploads` klasörlerine ve proje köküne (`.env` için) yazma izni verin.
4. Tarayıcıdan siteyi açın. `/kurulum` sihirbazı veritabanı, mağaza adı ve yönetici hesabını sorar; bitince kendini kapatır.
5. Panelden (`/panel/login`) bilgileri girin:

| Panel bölümü | Girilecekler |
|---|---|
| Ayarlar > Genel | Mağaza adı, iletişim, firma bilgileri, sosyal medya |
| Ayarlar > Görünüm | Renk paleti, logo, simge |
| Bannerlar | Ana sayfadaki üst (kaydırmalı), ikili, üçlü ve geniş bannerların görseli, yazısı, düğmesi ve bağlantısı |
| Ayarlar > Ödeme | iyzico anahtarları, banka hesapları, kapıda ödeme |
| Ayarlar > Kargo | Ücret, ücretsiz kargo sınırı, iade süresi |
| Ayarlar > Fatura | Entegratör API anahtarı, KDV oranları, faturanın ne zaman kesileceği |
| Ayarlar > E-posta | SMTP bilgileri (bildirimler için gerekli) |
| Ayarlar > Analitik | GA4, Tag Manager, Meta Pixel |
| Kategoriler, Ürünler | Mağazanın içeriği |

Sözleşme, KVKK, iade ve çerez metinleri hazır şablondur. Firma bilgileri otomatik yerleşir; yayına çıkmadan önce metinleri bir hukukçu kontrol etmelidir.

### Zamanlanmış görev

Pazaryerlerini eşitlemek, fatura sonuçlarını almak, kargo durumlarını yenilemek, yarım kalan kart ödemelerini kapatmak ve eski analitik kayıtlarını silmek için önerilir:

```
* * * * * php /site/yolu/artisan schedule:run >/dev/null 2>&1
```

Cron yoksa yarım kalan ödemeler, müşteriler ödeme sayfasını açtıkça kapatılır.

### Kargo takibi

**Kargo Firmaları** sayfasında firmanın web servis bilgilerini girin. Bilgileri tam olan firmayla gönderilen siparişlerde kargo hareketleri müşteriye ve panele kendiliğinden gelir, firma teslim edildi bildirince sipariş de teslim edilir (Ayarlar > Kargo ve İade'den kapatılabilir). Hareketler zamanlanmış görevle, görev yoksa sipariş ve panel sayfaları açıldıkça yenilenir. Yurtiçi, Aras, Sürat, PTT, DHL eCommerce (MNG) ve HepsiJet hazırdır; yenisi `config/cargo.php` ile eklenir.

Hesap olmadan denemek için yerel bilgisayarda bir firmanın servisini "Deneme" seçin.

### Pazaryerleri

**Pazaryerleri** sayfasında Trendyol veya N11 satıcı panelinden alınan API bilgileri girilir. Sonrasında:

1. **Kategoriler** sekmesinde mağaza kategorilerinin karşılığı bir kez seçilir.
2. **Ürünler** sekmesinde satılacak ürünler açılır. Pazaryerinde zaten olan ürün barkodundan (N11'de stok kodundan) eşleşir, olmayan oluşturulur.
3. Stok, fiyat ve açık/kapalı durumu mağazadan gider; siparişler panele gelir, stoktan düşer. Hazırlama, iptal (Trendyol) ve iade onayı (Trendyol) panelden bildirilir.

Eşitleme zamanlanmış görevle beş dakikada bir, görev yoksa panel sayfaları açıldıkça çalışır; mağazadaki satış ve ürün değişikliği beklemeden iletilir. Fotoğrafları pazaryeri siteden indirdiği için ürün oluşturmada sitenin https ile yayında olması gerekir. Yayındaki ürünün adı, açıklaması ve fotoğrafı, kargo etiketi ve N11 iade/iptali pazaryerinin kendi panelinden yönetilir. "Deneme Pazaryeri" yalnızca yerelde görünür, hesap istemeden bütün akışı gösterir. Yeni pazaryeri `config/marketplaces.php` ile eklenir.

### Fatura

**Ayarlar > Fatura**'da Nilvera seçilip API anahtarı girilir (Nilvera Portal > API Tanımları > Yeni Anahtar), **Kayıtlı anahtarı sına** ile denenir. Fatura sipariş sayfasından, **Faturalar** sayfasından toplu olarak veya sipariş kargoya verilince kendiliğinden kesilir.

- Alıcı e-Fatura kullanıyorsa e-Fatura, değilse e-Arşiv kesilir. Bireysel müşteriden kimlik numarası istenmez, faturaya 11111111111 yazılır.
- Fiyatlar KDV dahildir. Oranı yazılmamış ürün için ayarlardaki varsayılan kullanılır; KDV'den istisna ürün buradan faturalanmaz.
- e-Arşiv faturada taşıyıcının unvanı ve vergi numarası yer alır. Bilinen firmalar `config/invoices.php` içindedir, Kargo Firmaları sayfasından değiştirilebilir.
- Müşteri faturasını sipariş sayfasında görür, e-posta ile de alır. Trendyol'a PDF, N11'e bağlantı olarak iletilir (N11 için site https ile yayında olmalı).
- Kargoya verilmeden iptal edilen siparişin e-Arşiv faturası iptal edilir. Şirkete kesilen fatura ve e-Fatura mağazaya bırakılır, **Sorunlu** sekmesinde görünür. İade edilen üründe fatura iptal edilmez.
- Entegratör yoksa başka yerde kesilen fatura sipariş sayfasından PDF olarak yüklenir.

Yerel bilgisayarda "Deneme" seçilince hesap olmadan bütün akış görülür; belgenin üzerinde geçersiz olduğu yazar. Yayındaki sitede bu seçenek yoktur. KDV oranları ve fatura düzeni yayından önce mali müşavire onaylatılmalıdır. Yeni entegratör `config/invoices.php` ile eklenir.

### Excel ile ürün

**Ürünler > Excel ile Yükle / İndir**: stok ve fiyat listesi, bütün ürünler veya boş şablon indirilir, düzenlenip geri yüklenir. Değişiklikler kaydedilmeden önce gösterilir. Boş hücreye ve dosyada olmayan ürüne dokunulmaz.

### iyzico

Panelde anahtarları girip **Kayıtlı anahtarları sına** kullanın. Test için modu "Test (sandbox)" yapın ve sandbox anahtarlarını girin. Canlı ödeme için site HTTPS olmalıdır.

Anahtar girilmemişken yerel bilgisayarda (`localhost`, `*.test`) kart ödemesi deneme modunda açılır: örnek kart formu ve 3D ekranı gösterilir, para çekilmez. Forma istediğiniz rakamları yazabilirsiniz; kart bilgisi tarayıcıda kalır, sunucuya gitmez. Yetersiz bakiyeyi denemek için `4111 1111 1111 1129` yazın. Yayındaki sitede deneme modu kapalıdır ve anahtar yoksa kart seçeneği görünmez. Yayındaki bir tanıtım sitesinde açmak için `.env` dosyasına `DEMO_PAYMENT=true` yazın; gerçek mağazada kullanmayın.

## Yerelde çalıştırma (XAMPP)

```apache
<VirtualHost *:80>
    ServerName ecommerce.test
    DocumentRoot "/Users/KULLANICI/Projects/ecommerce/public"
    <Directory "/Users/KULLANICI/Projects/ecommerce/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

`/etc/hosts` dosyasına `127.0.0.1 ecommerce.test` ekleyin, Apache'yi yeniden başlatın ve `http://ecommerce.test` adresini açın. Komut satırından kurulum için `php artisan store:install`.

## Geliştirme

```bash
composer install && npm install
npm run build                    # scss ve public/vendor
php artisan test
```

- Ayar alanları: `config/store.php`. Buraya eklenen alan panelde kendiliğinden görünür, kodda `setting('anahtar')` ile okunur.
- Ödeme yöntemleri: `app/Services/Payments`
- Fatura: `app/Services/Invoices`
- Sipariş, stok, iptal ve iade kuralları: `app/Services/OrderService.php`
