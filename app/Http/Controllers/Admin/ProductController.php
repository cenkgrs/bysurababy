<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categories;
use App\Models\Prices;
use App\Models\ProductImages;
use App\Models\Products;
use App\Models\SalesWith;
use App\Models\SubCategories;
use App\Models\User\Favorites;
use App\Services\Marketplaces\MarketplaceSync;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /** Trendyol'un kabul ettiği barkod biçimi. */
    private const BARCODE = ['string', 'max:40', 'regex:/^[\p{L}\p{N}._\-]+$/u'];

    public function index(Request $request)
    {
        $products = Products::with('price', 'category', 'sub_category')->with(['variants'])
            ->when($request->filled('code'), function ($q) {
                $like = '%'.addcslashes(request_text('code'), '%_\\').'%';
                $q->where(fn ($q) => $q->where('code', 'like', $like)->orWhere('name', 'like', $like));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')))
            ->when($request->filled('sub_category'), fn ($q) => $q->where('sub_category_id', $request->integer('sub_category')))
            ->when($request->filled('gender'), fn ($q) => $q->where('gender', $request->input('gender')))
            ->when($request->input('stock') === 'out', fn ($q) => $q->where(fn ($q) => $q->where('stock', '<=', 0)->orWhereHas('variants', fn ($v) => $v->where('stock', '<=', 0))))
            ->whereNull('parent_id')->latest('id')->paginate(30)->withQueryString();

        return view('admin.products.index', ['products' => $products, 'categories' => Categories::orderBy('rating')->get(), 'sub_categories' => SubCategories::get()]);
    }

    public function create()
    {
        return $this->form(new Products(['status' => 1, 'stock' => 1]));
    }

    public function edit(int $id)
    {
        return $this->form(Products::with('price', 'images', 'variants')->whereNull('parent_id')->findOrFail($id));
    }

    private function form(Products $product)
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Categories::orderBy('rating')->get(),
            'sub_categories' => SubCategories::orderBy('rating')->get(),
            'relatives' => $product->exists ? SalesWith::where('product_id', $product->id)->pluck('relative_id')->all() : [],
            'others' => $product->exists ? Products::whereNull('parent_id')->where('id', '!=', $product->id)->orderBy('name')->get(['id', 'name', 'code']) : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $product = $this->persist($request, new Products);

        return redirect()->route('admin.products.edit', $product->id)->with('success_message', 'Ürün eklendi. Aşağıdan renk ve beden seçenekleri ekleyebilirsiniz.');
    }

    public function update(Request $request, int $id)
    {
        $this->persist($request, Products::whereNull('parent_id')->findOrFail($id));

        return back()->with('success_message', 'Ürün güncellendi');
    }

    private function persist(Request $request, Products $product): Products
    {
        $request->merge(array_map(fn ($v) => is_string($v) ? str_replace(',', '.', $v) : $v, $request->only('purchase_price', 'sale_price', 'list_price')));

        $input = $request->validate([
            'name' => 'required|string|max:191',
            'code' => ['required', 'string', 'max:50', Rule::unique('products')->where(fn ($q) => $q->whereNull('parent_id'))->ignore($product->id)],
            'barcode' => ['nullable', ...self::BARCODE, Rule::unique('products')->ignore($product->id)],
            'brand' => 'nullable|string|max:100',
            'vat_rate' => 'nullable|in:0,1,10,20',
            'category' => 'required|exists:categories,id',
            'sub_category' => ['nullable', Rule::exists('sub_categories', 'id')->where('category_id', $request->input('category'))],
            'purchase_price' => 'nullable|numeric|min:0|max:9999999',
            'sale_price' => 'required|numeric|min:0.01|max:9999999',
            'list_price' => 'nullable|numeric|gt:sale_price|max:9999999',
            'stock' => 'required|integer|min:0|max:1000000',
            'color' => ['nullable', Rule::in(array_keys(config('store.colors')))],
            'gender' => ['nullable', Rule::in(array_keys(Products::genders()))],
            'age' => 'nullable|string|max:50',
            'status' => 'required|boolean',
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:60000',
            'image' => 'nullable|'.Uploads::RULES,
            'images' => 'nullable|array|max:10',
            'images.*' => Uploads::RULES,
        ], [
            'list_price.gt' => 'İndirimsiz fiyat satış fiyatından yüksek olmalı.',
            'barcode.unique' => 'Bu barkod başka bir üründe veya seçenekte kullanılıyor.',
            'barcode.regex' => 'Barkodda yalnızca harf, rakam, nokta, tire ve alt çizgi olabilir.',
            'code.unique' => 'Bu ürün kodu başka bir üründe kullanılıyor.',
            'sub_category.exists' => 'Alt kategori seçilen kategoriye ait değil.',
        ]);

        return DB::transaction(function () use ($request, $input, $product) {
            $product->fill([
                'name' => $input['name'], 'code' => $input['code'], 'barcode' => $input['barcode'] ?? null, 'brand' => $input['brand'] ?? null, 'vat_rate' => $input['vat_rate'] ?? null, 'category_id' => $input['category'], 'sub_category_id' => $input['sub_category'] ?? null,
                'color' => $input['color'] ?? null, 'gender' => $input['gender'] ?? null, 'age' => $input['age'] ?? null, 'stock' => $input['stock'],
                'status' => $input['status'], 'short_description' => $input['short_description'] ?? null, 'description' => $input['description'] ?? null,
            ]);

            if ($file = $request->file('image')) {
                Uploads::delete($product->photo);
                $product->photo = Uploads::store($file, 'products');
            }
            $product->save();

            $price = Prices::updateOrCreate(['id' => $product->price_id], [
                'product_id' => $product->id, 'purchase_price' => $input['purchase_price'] ?? 0, 'sale_price' => $input['sale_price'], 'list_price' => $input['list_price'] ?? null,
            ]);
            $product->update(['price_id' => $price->id]);

            foreach ($request->file('images', []) as $file) {
                ProductImages::create(['product_id' => $product->id, 'photo' => Uploads::store($file, 'products')]);
            }

            // Seçenekler ana ürünün ortak bilgilerini taşır.
            Products::where('parent_id', $product->id)->update($product->only('name', 'code', 'brand', 'vat_rate', 'category_id', 'sub_category_id', 'gender', 'price_id', 'status'));
            MarketplaceSync::changed(Products::whereKey($product->id)->orWhere('parent_id', $product->id)->pluck('id')->all());

            return $product;
        });
    }

    /** Renk / beden seçeneğini ekler, günceller veya siler. */
    public function saveVariant(Request $request, int $id)
    {
        $product = Products::whereNull('parent_id')->findOrFail($id);
        $variant = $request->filled('variant_id') ? Products::where('parent_id', $id)->findOrFail($request->integer('variant_id')) : null;

        if ($request->has('delete') && $variant) {
            $this->remove($variant);
            MarketplaceSync::changed();

            return back()->with('success_message', 'Seçenek silindi');
        }

        $input = $request->validate([
            'color' => ['nullable', 'required_without:age', Rule::in(array_keys(config('store.colors')))],
            'age' => 'nullable|string|max:50',
            'stock' => 'required|integer|min:0|max:1000000',
            'barcode' => ['nullable', ...self::BARCODE, Rule::unique('products')->ignore($variant?->id)],
            'image' => 'nullable|'.Uploads::RULES,
        ], ['barcode.unique' => 'Bu barkod başka bir üründe veya seçenekte kullanılıyor.', 'color.required_without' => 'Renk veya '.mb_strtolower(setting('size_label')).' girin.']);

        $values = ['color' => $input['color'] ?? null, 'age' => $input['age'] ?? null, 'barcode' => $input['barcode'] ?? null, 'stock' => $input['stock'], 'status' => $product->status];

        $duplicate = Products::where(fn ($q) => $q->where('parent_id', $id)->orWhere('id', $id))
            ->where('color', $values['color'])->where('age', $values['age'])->when($variant, fn ($q) => $q->where('id', '!=', $variant->id))->exists();
        if ($duplicate) {
            return back()->withInput()->with('error_message', 'Bu renk ve '.mb_strtolower(setting('size_label')).' zaten var.');
        }

        if ($file = $request->file('image')) {
            Uploads::delete($variant?->photo);
            $values['photo'] = Uploads::store($file, 'products');
        } elseif (! $variant) {
            // Aynı renkteki başka bir seçeneğin fotoğrafı varsa kopyalanır, yoksa ana fotoğraf.
            $source = Products::where('parent_id', $id)->where('color', $values['color'])->whereNotNull('photo')->value('photo') ?? $product->photo;
            $values['photo'] = Uploads::copy($source);
        }

        if ($variant) {
            $variant->update($values);
        } else {
            Products::create($values + $product->only('name', 'code', 'brand', 'vat_rate', 'category_id', 'sub_category_id', 'gender', 'price_id') + ['parent_id' => $id]);
        }

        MarketplaceSync::changed($variant ? [$variant->id] : []);

        return back()->with('success_message', $variant ? 'Seçenek güncellendi' : 'Seçenek eklendi');
    }

    public function deleteImage(int $id)
    {
        $image = ProductImages::findOrFail($id);
        Uploads::delete($image->photo);
        $image->delete();

        return back()->with('success_message', 'Fotoğraf silindi');
    }

    /** "Birlikte alabileceğiniz ürünler" listesi. */
    public function saveRelatives(Request $request, int $id)
    {
        Products::whereNull('parent_id')->findOrFail($id);
        $input = $request->validate(['relatives' => 'nullable|array|max:12', 'relatives.*' => 'integer|exists:products,id']);

        DB::transaction(function () use ($id, $input) {
            SalesWith::where('product_id', $id)->delete();
            foreach (array_values(array_unique($input['relatives'] ?? [])) as $i => $relative) {
                if ((int) $relative !== $id) {
                    SalesWith::create(['product_id' => $id, 'relative_id' => $relative, 'rating' => $i]);
                }
            }
        });

        return back()->with('success_message', 'Önerilen ürünler güncellendi');
    }

    public function destroy(int $id)
    {
        $product = Products::with('variants', 'images')->whereNull('parent_id')->findOrFail($id);

        DB::transaction(function () use ($product) {
            $product->variants->each(fn ($v) => $this->remove($v));
            SalesWith::where('product_id', $product->id)->orWhere('relative_id', $product->id)->delete();
            Favorites::where('product_id', $product->id)->delete();
            Prices::whereKey($product->price_id)->delete();
            $this->remove($product);
        });
        MarketplaceSync::changed();

        return redirect()->route('admin.products')->with('success_message', 'Ürün silindi. Geçmiş siparişlerdeki kayıtları durur.');
    }

    private function remove(Products $product): void
    {
        foreach ($product->images as $image) {
            Uploads::delete($image->photo);
            $image->delete();
        }
        Uploads::delete($product->photo);
        $product->delete();
    }
}
