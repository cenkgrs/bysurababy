<?php

namespace Database\Seeders;

use App\Models\Banners;
use Illuminate\Database\Seeder;

/** Örnek bannerlar. Tek başına da çalıştırılabilir; yalnızca örnek görselli bannerları yeniler. */
class DemoBannerSeeder extends Seeder
{
    public function run(): void
    {
        Banners::where('photo', 'like', 'demo/%')->delete();

        foreach ([
            ['index', 'hero-1', 'Yeni Sezon', 'Sezonun öne çıkan parçalarını keşfedin', 'Alışverişe Başla', '/products'],
            ['index', 'hero-2', 'Günlük Şıklık', 'Her güne uyan rahat tasarımlar', 'Ürünleri İncele', '/products'],
            ['double', 'ikili-1', 'Giyim', 'Üst giyimden pantolona', 'Keşfet', '/kategori/giyim'],
            ['double', 'ikili-2', 'Ayakkabı', 'Adımlarınıza eşlik eder', 'Keşfet', '/kategori/ayakkabi'],
            ['triple', 'uclu-1', 'Elbiseler', null, 'İncele', '/kategori/giyim'],
            ['triple', 'uclu-2', 'Tişörtler', null, 'İncele', '/kategori/giyim'],
            ['triple', 'uclu-3', 'Çantalar', null, 'İncele', '/kategori/aksesuar'],
            ['middle', 'genis-1', 'Bizimle Çalışmak İster misin?', 'Başvuru formunu doldurun, sizi arayalım', 'Başvur', '/partner'],
        ] as $sort => [$slug, $photo, $title, $subtitle, $button, $link]) {
            Banners::create(compact('slug', 'title', 'subtitle', 'button', 'link', 'sort') + ['photo' => "demo/$photo.jpg", 'text_style' => in_array($slug, ['index', 'middle']) ? 'light' : 'dark', 'status' => true]);
        }
    }
}
