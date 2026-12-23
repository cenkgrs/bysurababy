<?php

namespace App\Console\Commands;

use App\Models\Products;
use App\Models\Reviews;
use App\Models\User;
use App\Support\DemoMode;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Değerlendirme alanının dolu halini görmek için. Yalnızca geliştirme bilgisayarında çalışır, müşteri paketine girmez. */
class SampleReviews extends Command
{
    protected $signature = 'store:sample-reviews {--delete : Örnek değerlendirmeleri ve üyelerini siler}';

    protected $description = 'Örnek ürünlere deneme değerlendirmeleri ekler';

    private const DOMAIN = '@ornek.invalid';

    private const PEOPLE = ['Elif Demir', 'Mert Kaya', 'Zeynep Arslan', 'Can Yıldız', 'Selin Aydın', 'Burak Şahin', 'Deniz Koç', 'Ece Öztürk'];

    private const REVIEWS = [
        [5, 'Beklediğimden çok daha güzel geldi. Kumaşı kaliteli, dikişleri düzgün. Paketleme de özenliydi, ikinci günde elime ulaştı. Aynı üründen farklı renkte bir tane daha alacağım.'],
        [5, 'Tam görseldeki gibi.'],
        [4, 'Rengi ve duruşu güzel, yalnız kargo bir gün gecikti. Üründen memnunum.'],
        [5, 'Hediye olarak aldım, çok beğenildi. Hızlı gönderim için teşekkürler.'],
        [3, 'Ürün fena değil ama rengi ekranda göründüğünden biraz daha koyu. Yine de kullanıyorum.'],
        [4, 'Fiyatına göre gayet iyi. Birkaç kez kullandım, bir sorun yaşamadım. Benzer ürünlere bakanlara önerebilirim, yalnız ölçü tablosuna bakmadan sipariş vermeyin.'],
        [5, 'Çok rahat, her gün kullanıyorum.'],
        [2, 'Bana uygun gelmedi, iade ettim. İade süreci sorunsuzdu.'],
        [5, 'İkinci alışım, yine memnun kaldım.'],
        [4, 'Güzel ürün, tavsiye ederim.'],
    ];

    public function handle(): int
    {
        if (! DemoMode::local()) {
            $this->error('Örnek değerlendirmeler yalnızca yerel adreste (localhost veya .test) eklenir.');

            return self::FAILURE;
        }

        $users = User::where('email', 'like', '%'.self::DOMAIN);
        Reviews::whereIn('user_id', $users->pluck('id'))->delete();

        if ($this->option('delete')) {
            $users->delete();
            $this->info('Örnek değerlendirmeler silindi.');

            return self::SUCCESS;
        }

        $people = array_map(fn ($name) => User::firstOrCreate(
            ['email' => Str::slug($name, language: 'tr').self::DOMAIN],
            ['name' => $name, 'password' => Str::random(40)],
        )->id, self::PEOPLE);

        $count = 0;
        foreach (Products::whereNull('parent_id')->where('photo', 'like', 'demo/%')->orderBy('id')->get() as $i => $product) {
            // Son ürün boş kalır ki değerlendirmesiz görünüm de görülebilsin.
            $total = [8, 5, 3, 7, 1, 4, 6, 0][$i % 8];
            for ($n = 0; $n < $total; $n++) {
                [$rating, $comment] = self::REVIEWS[($i * 3 + $n) % count(self::REVIEWS)];
                $review = new Reviews(['user_id' => $people[($i + $n) % count($people)], 'product_id' => $product->id, 'request_id' => 'ORNEK', 'rating' => $rating, 'comment' => $comment]);
                $review->created_at = now()->subDays($n * 6 + $i + 1);
                $review->save();
                // Panelde onay bekleyen yorum da görünsün.
                $review->setState($n === 0 && $i < 2 ? 'waiting' : 'verified');
                $count++;
            }
        }
        $this->info("$count örnek değerlendirme eklendi. Silmek için: php artisan store:sample-reviews --delete");

        return self::SUCCESS;
    }
}
