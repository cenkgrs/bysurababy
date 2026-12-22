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
            'middle_banners' => setting('home_middle_banner') ? Banners::active('middle') : collect(),
            'category_stickers' => setting('home_categories') ? $this->categoryStickers() : collect(),
            'last_products' => setting('home_last') ? Products::listed()->latest('id')->take(4)->get() : collect(),
            'popular_products' => setting('home_popular') ? $this->popularProducts() : collect(),
            'blogs' => setting('home_blogs') ? Blogs::where('status', 1)->latest('id')->take(3)->get() : collect(),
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
            ->sortBy(fn ($p) => $ids->search($p->id))->take(4)->values();
    }

    /** Kategorinin görseli yoksa ilk ürününün fotoğrafı kullanılır. */
    private function categoryStickers()
    {
        return Categories::listed()->take(12)->map(function ($category) {
            $category->image_url = $category->photo ? upload_url($category->photo) : $category->products()->first()->image_url;

            return $category;
        });
    }

    private function stickers(): array
    {
        $stickers = [];

        foreach ([1 => 'black', 2 => 'primary', 3 => 'dark-turqouise'] as $i => $background) {
            $limit = (float) setting('cargo_free_limit');
            $text = trim((string) setting("sticker_$i"));

            // Ücretsiz kargo sınırı kapalıysa onu anlatan kutu da gösterilmez.
            if ($text === '' || (str_contains($text, '{limit}') && $limit <= 0)) {
                continue;
            }

            $stickers[] = [
                'text' => str_replace('{limit}', number_format($limit, 0, ',', '.'), $text),
                'background' => $background,
                'icon' => 'fa '.setting("sticker_{$i}_icon"),
            ];
        }

        return $stickers;
    }
}
