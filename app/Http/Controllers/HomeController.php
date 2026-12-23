<?php

namespace App\Http\Controllers;

use App\Models\Banners;
use App\Models\Blogs;
use App\Models\BookingItems;
use App\Models\Bookings;
use App\Models\Categories;
use App\Models\Products;

class HomeController extends Controller
{
    public function index()
    {
        return view('home.index', [
            'banners' => setting('home_banners') ? Banners::active('index') : collect(),
            'double_banners' => setting('home_double_banner') ? Banners::active('double') : collect(),
            'triple_banners' => setting('home_triple_banner') ? Banners::active('triple') : collect(),
            'middle_banners' => setting('home_middle_banner') ? Banners::active('middle') : collect(),
            'category_stickers' => setting('home_categories') ? Categories::listed()->take(12) : collect(),
            'last_products' => setting('home_last') ? Products::listed()->latest('id')->take(8)->get() : collect(),
            'popular_products' => setting('home_popular') ? $this->popularProducts() : collect(),
            'blogs' => setting('home_blogs') ? Blogs::where('status', 1)->latest('id')->take(3)->get() : collect(),
            'marquee' => setting('home_marquee') ? collect(explode("\n", (string) setting('marquee_text')))->map($this->fillLimit(...))->filter()->values() : collect(),
            'stickers' => setting('home_stickers') ? $this->stickers() : [],
        ]);
    }

    private function popularProducts()
    {
        // Seçenekler (renk, beden) ana ürünün satışına sayılır.
        $ids = BookingItems::join('products', 'products.id', '=', 'booking_items.product_id')
            ->whereIn('booking_items.request_id', Bookings::sold()->select('request_id'))
            ->selectRaw('COALESCE(products.parent_id, products.id) as main_id, SUM(booking_items.quantity) as sold')
            ->groupBy('main_id')->orderByDesc('sold')->take(12)->pluck('main_id');

        return Products::listed()->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => $ids->search($p->id))->values();
    }

    private function stickers(): array
    {
        $stickers = [];

        foreach ([1 => 'black', 2 => 'primary', 3 => 'dark-turqouise'] as $i => $background) {
            if (! $text = $this->fillLimit((string) setting("sticker_$i"))) {
                continue;
            }

            $stickers[] = [
                'text' => $text,
                'background' => $background,
                'icon' => 'fa '.setting("sticker_{$i}_icon"),
            ];
        }

        return $stickers;
    }

    /** Ücretsiz kargo sınırı kapalıysa onu anlatan yazı gösterilmez. */
    private function fillLimit(string $text): ?string
    {
        $limit = (float) setting('cargo_free_limit');

        if (str_contains($text, '{limit}') && $limit <= 0) {
            return null;
        }

        return trim(str_replace('{limit}', number_format($limit, 0, ',', '.'), $text)) ?: null;
    }
}
