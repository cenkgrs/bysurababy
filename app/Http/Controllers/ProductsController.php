<?php

namespace App\Http\Controllers;

use App\Models\Categories;
use App\Models\Products;
use App\Models\SalesWith;
use App\Models\SubCategories;
use App\Models\User\Favorites;
use App\Services\Analytics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductsController extends Controller
{
    private const SORTS = ['new' => 'En yeniler', 'price-asc' => 'Fiyat (artan)', 'price-desc' => 'Fiyat (azalan)'];

    public function index(Request $request)
    {
        $category = $request->filled('category') ? Categories::with('subCategories')->find($request->integer('category')) : null;
        $sub = $request->filled('sub_category') ? SubCategories::with('category.subCategories')->find($request->integer('sub_category')) : null;
        $category = $sub?->category ?? $category;

        return $this->listing($request, $category, $sub);
    }

    public function listing(Request $request, ?Categories $category, ?SubCategories $sub = null)
    {
        $search = request_text('q');
        $min = $this->amount($request->input('price-min'));
        $max = $this->amount($request->input('price-max'));
        $gender = $request->input('gender');

        $products = Products::listed()->withCount('reviews')
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($sub, fn ($q) => $q->where('sub_category_id', $sub->id))
            ->when(is_string($gender) && isset(Products::genders()[$gender]), fn ($q) => $q->where('gender', $gender))
            ->when($search !== '', fn ($q) => $this->matching($q, $search))
            ->when($min !== null, fn ($q) => $q->whereHas('price', fn ($p) => $p->where('sale_price', '>=', $min)))
            ->when($max !== null, fn ($q) => $q->whereHas('price', fn ($p) => $p->where('sale_price', '<=', $max)));

        match ($request->input('sort')) {
            'price-asc' => $products->orderByRaw('(select sale_price from prices where prices.id = products.price_id) asc'),
            'price-desc' => $products->orderByRaw('(select sale_price from prices where prices.id = products.price_id) desc'),
            default => $products->latest('id'),
        };

        $crumbs = [__('Ürünler') => route('products')];
        if ($category) {
            $crumbs[$category->name] = route('category', $category->slug);
        }
        if ($sub) {
            $crumbs[$sub->name] = route('products', ['sub_category' => $sub->id]);
        }

        $title = $sub?->name ?? $category?->name ?? ($search !== '' ? '"'.$search.'" '.__('için sonuçlar') : __('Ürünler'));

        return view('products.index', [
            'products' => $products->paginate(30)->withQueryString(),
            'categories' => Categories::listed(),
            'category' => $category,
            'sub_category' => $sub,
            'sorts' => self::SORTS,
            'title' => $title,
            'head_image' => $category?->image_url,
            'breadcrumbs' => $this->breadcrumbs($crumbs),
        ]);
    }

    /** Arama kutusundaki öneriler. */
    public function search(Request $request)
    {
        $text = request_text('text');

        if (mb_strlen($text) < 2) {
            return ['results' => []];
        }

        $like = '%'.addcslashes($text, '%_\\').'%';
        $results = Categories::whereHas('products')->where('name', 'like', $like)->take(3)->get()
            ->map(fn ($c) => ['name' => $c->name, 'type' => 'Kategori', 'route' => route('category', $c->slug)])->toBase();
        $products = $this->matching(Products::listed(), $text)->take(6)->get()
            ->map(fn ($p) => ['name' => $p->name, 'type' => money($p->price->sale_price).' ₺', 'route' => route('product', $p->id)])->toBase();

        return ['results' => $results->concat($products)->all()];
    }

    private function matching($query, string $text)
    {
        foreach (preg_split('/\s+/', $text) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $like)
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like))
                ->orWhereHas('sub_category', fn ($c) => $c->where('name', 'like', $like)));
        }

        return $query;
    }

    private function amount($value): ?float
    {
        $value = is_string($value) ? str_replace(',', '.', trim($value)) : null;

        return is_numeric($value) ? (float) $value : null;
    }

    public function product(Request $request, Analytics $analytics, int $product_id)
    {
        $product = Products::with('price', 'category', 'sub_category', 'images')->where('status', 1)->whereNotNull('price_id')->find($product_id);
        $main = $product?->parent_id ? Products::with('images')->where('status', 1)->find($product->parent_id) : $product;

        if (! $product || ! $main) {
            return redirect()->route('products')->with('error_message', __('Aradığınız ürün bulunamadı'));
        }

        // Ana ürün ve seçenekleri; renk ve beden bağlantıları bu listeden kurulur.
        $variants = collect([$main])->concat($main->colors)->values();
        $relatives = SalesWith::where('product_id', $main->id)->orderBy('rating')->pluck('relative_id');

        $similar = Products::listed()->where('id', '!=', $main->id)
            ->when($relatives->isNotEmpty(), fn ($q) => $q->whereIn('id', $relatives), fn ($q) => $q->where('category_id', $main->category_id))
            ->latest('id')->take(10)->get();

        if (! Auth::guard('admin')->check()) {
            $analytics->track($request, 'product', $main->id);
        }

        return view('products.product.index', [
            'product' => $product,
            'main' => $main,
            'variants' => $variants,
            'photos' => collect([$product->image_url])->concat(($product->images->isNotEmpty() ? $product : $main)->images->pluck('image_url'))->unique()->values(),
            'reviews' => $main->reviews()->with('user')->take(50)->get(),
            'similar_products' => $similar,
            'favorite' => Auth::check() ? Favorites::where('product_id', $main->id)->where('user_id', Auth::id())->first() : null,
            'page_title' => $product->name,
            'meta_description' => $main->short_description ?: strip_tags((string) $main->description),
            'share_image' => $product->photo ? $product->image_url : null,
            'breadcrumbs' => $this->breadcrumbs([
                __('Ürünler') => route('products'),
                $product->category?->name ?? '-' => $product->category ? route('category', $product->category->slug) : route('products'),
                $product->name => route('product', $product->id),
            ]),
        ]);
    }
}
