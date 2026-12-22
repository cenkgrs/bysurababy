<?php

namespace Database\Seeders;

use App\Models\Banners;
use App\Models\Blogs;
use App\Models\Categories;
use App\Models\Prices;
use App\Models\Products;
use App\Models\SalesWith;
use App\Models\SubCategories;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Müşteriye boş site göstermemek için örnek içerik. Panelden silinebilir. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Products::exists()) {
            return;
        }

        $categories = [];
        $order = 0;
        foreach (['Giyim' => ['Üst Giyim', 'Alt Giyim', 'Elbise'], 'Ayakkabı' => ['Spor Ayakkabı'], 'Aksesuar' => ['Çanta', 'Şapka']] as $name => $children) {
            $main = Categories::create(['name' => $name, 'slug' => Str::slug($name, language: 'tr'), 'rating' => $order++,
                'photo' => ['Giyim' => 'demo/kazak-orange.jpg', 'Ayakkabı' => 'demo/ayakkabi-blue.jpg', 'Aksesuar' => 'demo/canta-brown.jpg'][$name]]);
            $categories[$name] = $main;
            foreach ($children as $i => $child) {
                $categories[$child] = SubCategories::create(['category_id' => $main->id, 'name' => $child, 'slug' => Str::slug($child, language: 'tr'), 'rating' => $i]);
            }
        }

        // [ad, dosya, kategori, alt kategori, cinsiyet, alış, satış, indirimsiz, renkler, bedenler]
        $products = [
            ['Kanvas Kep', 'sapka', 'Aksesuar', 'Şapka', 'unisex', 90, 249.90, null, ['beige', 'navy'], []],
            ['Günlük Sırt Çantası', 'sirt', 'Aksesuar', 'Çanta', 'unisex', 420, 899.90, 1099.90, ['yellow', 'green'], []],
            ['Klasik El Çantası', 'canta', 'Aksesuar', 'Çanta', 'female', 510, 1249.90, null, ['brown'], []],
            ['Bilekli Spor Ayakkabı', 'ayakkabi', 'Ayakkabı', 'Spor Ayakkabı', 'unisex', 640, 1499.90, null, ['blue', 'black'], ['38', '39', '40', '41']],
            ['Rahat Kesim Pantolon', 'pantolon', 'Giyim', 'Alt Giyim', 'male', 260, 649.90, null, ['navy', 'beige'], ['S', 'M', 'L']],
            ['Kloş Elbise', 'elbise', 'Giyim', 'Elbise', 'female', 330, 799.90, 949.90, ['red', 'lilac'], ['S', 'M', 'L']],
            ['Desenli Triko Kazak', 'kazak', 'Giyim', 'Üst Giyim', 'unisex', 290, 699.90, null, ['orange', 'mint', 'gray'], ['S', 'M', 'L', 'XL']],
            ['Pamuklu Basic Tişört', 'tisort', 'Giyim', 'Üst Giyim', 'unisex', 110, 299.90, null, ['white', 'navy', 'green'], ['S', 'M', 'L', 'XL']],
        ];

        $ids = [];
        foreach ($products as $n => [$name, $file, $category, $sub, $gender, $purchase, $sale, $list, $colors, $sizes]) {
            $price = Prices::create(['purchase_price' => $purchase, 'sale_price' => $sale, 'list_price' => $list, 'product_id' => 0]);
            $common = ['name' => $name, 'code' => 'DEMO-'.($n + 1), 'category_id' => $categories[$category]->id, 'sub_category_id' => $categories[$sub]->id,
                'gender' => $gender, 'price_id' => $price->id, 'status' => 1];
            $main = null;

            foreach ($colors as $color) {
                foreach ($sizes ?: [null] as $size) {
                    $product = Products::create($common + ['color' => $color, 'age' => $size, 'stock' => 25, 'photo' => "demo/$file-$color.jpg", 'parent_id' => $main?->id]
                        + ($main ? [] : ['short_description' => 'Bu bir örnek üründür. Panelden düzenleyebilir veya silebilirsiniz.',
                            'description' => '<p>Ürünün kumaşı, ölçüleri ve kullanım bilgileri burada yer alır. Metin, liste ve görsel ekleyebilirsiniz.</p><ul><li>Yumuşak dokulu malzeme</li><li>Günlük kullanıma uygun</li><li>30 derecede yıkanabilir</li></ul>']));
                    $main ??= $product;
                }
            }

            $price->update(['product_id' => $main->id]);
            $ids[] = $main->id;
        }

        SalesWith::create(['product_id' => $ids[7], 'relative_id' => $ids[4], 'rating' => 0]);
        SalesWith::create(['product_id' => $ids[7], 'relative_id' => $ids[0], 'rating' => 1]);

        // Üst banner hazır bekler; müşteri kendi görselini yükleyince panelden açılır.
        Banners::create(['slug' => 'index', 'photo' => 'demo/banner-1.jpg', 'title' => 'Yeni sezon', 'link' => '/products', 'sort' => 1, 'status' => false]);
        Banners::create(['slug' => 'index', 'photo' => 'demo/banner-2.jpg', 'title' => 'Günlük şıklık', 'link' => '/products', 'sort' => 2, 'status' => false]);
        Banners::create(['slug' => 'middle', 'photo' => 'demo/banner-alt.jpg', 'title' => 'Bizimle çalışmak ister misin?', 'link' => '/partner', 'sort' => 1, 'status' => true]);

        $text = '<p>Bu bir örnek yazıdır. Panelden düzenleyebilir, silebilir veya yenisini ekleyebilirsiniz.</p><p>Ürünlerinizi anlatan yazılar, arama motorlarında daha kolay bulunmanızı sağlar.</p>';
        foreach (['Kombin Önerileri' => 'Birkaç temel parçayla kolayca yapabileceğiniz kombinler.', 'Deri Çanta Bakımı' => 'Çantanızın uzun süre yeni görünmesi için pratik bilgiler.', 'Doğru Beden Nasıl Seçilir?' => 'Alışverişten önce ölçü almanın kolay yolu.'] as $title => $description) {
            Blogs::create(['title' => $title, 'slug' => Str::slug($title, language: 'tr'), 'description' => $description, 'text' => $text, 'banner' => 'demo/blog-'.(Blogs::count() + 1).'.jpg', 'status' => 1]);
        }
    }
}
