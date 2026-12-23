<?php

namespace App\Services\Marketplaces;

use App\Models\MarketplaceCategories;
use App\Models\MarketplaceListings;
use App\Models\Marketplaces;
use App\Models\Products;
use App\Services\ProductSheet;
use Illuminate\Support\Collection;

/** Mağazadaki ürünü pazaryerinin istediği bilgilere çevirir; eksik bilgiyi mağaza sahibinin anlayacağı dille söyler. */
class ListingBuilder
{
    /** Kaynak => [etiket, pazaryeri özellik adında geçen sözcükler] */
    public const SOURCES = [
        'color' => ['Ürünün rengi', ['renk', 'color']],
        'size' => ['Ürünün bedeni', ['beden', 'numara', 'yas', 'size']],
        'gender' => ['Ürünün cinsiyeti', ['cinsiyet']],
        'brand' => ['Ürünün markası', ['marka']],
    ];

    private const GENDERS = ['female' => ['Kadın / Kız', 'Kadın', 'Kız', 'Kız Çocuk'], 'male' => ['Erkek', 'Erkek Çocuk'], 'unisex' => ['Unisex', 'Kadın / Erkek']];

    private Collection $mappings;

    public function __construct(private Marketplaces $marketplace, private MarketplaceDriver $driver)
    {
        $this->mappings = $marketplace->categories()->get()->keyBy(fn ($c) => $c->category_id.'-'.$c->sub_category_id);
    }

    public function mapping(Products $product): ?MarketplaceCategories
    {
        return $this->mappings[$product->category_id.'-'.($product->sub_category_id ?? 0)] ?? $this->mappings[$product->category_id.'-0'] ?? null;
    }

    public function build(MarketplaceListings $listing, array $values): array
    {
        $product = $listing->product;
        $main = $product->parent ?? $product;

        $mapping = $this->mapping($product) ?? throw new MarketplaceException('"'.($product->sub_category?->name ?? $product->category?->name).'" kategorisinin '.$this->marketplace->name.' karşılığı seçilmedi.');
        if ($this->driver->key === 'barcode' && ! $product->barcode) {
            throw new MarketplaceException('Barkod yazılmamış.');
        }
        $item = [
            'sku' => $listing->sku, 'barcode' => $product->barcode, 'group' => $main->code, 'title' => $main->name,
            'description' => $main->description ?: ($main->short_description ?: $main->name),
            'category' => $mapping->remote_id, 'brand' => $product->brand ?: (string) $this->marketplace->option('brand'), 'brand_id' => null,
            'vat' => (int) ($product->vat_rate ?? $this->marketplace->option('vat_rate')), 'images' => $this->images($product, $main),
        ] + $values;

        if ($this->marketplace->driver === 'trendyol') {
            if ($item['brand'] === '') {
                throw new MarketplaceException('Marka yazılmamış. Ürüne yazın ya da Bağlantı sayfasında varsayılan marka belirleyin.');
            }
            $item['brand_id'] = $this->driver->brand($item['brand']) ?? throw new MarketplaceException('"'.$item['brand'].'" markası '.$this->marketplace->name.' marka listesinde bulunamadı. Yazılışını kontrol edin.');
        }

        $item['attributes'] = [];
        foreach ($this->driver->attributes($mapping->remote_id) as $attribute) {
            if ($value = $this->attribute($attribute, $mapping, $product, $item['brand'])) {
                $item['attributes'][] = ['id' => $attribute['id']] + $value;
            }
        }

        return $item;
    }

    /** Kural seçilmemişse kaynak özelliğin adından anlaşılır. */
    public static function source(array $attribute, array $rules): string
    {
        if (isset($rules[$attribute['id']]['source'])) {
            return $rules[$attribute['id']]['source'];
        }
        $name = ProductSheet::plain($attribute['name']);
        foreach (self::SOURCES as $source => [, $words]) {
            foreach ($words as $word) {
                // "yas" sözcüğü "yastık" gibi adlarda geçmesin diye kısa olan tam aranır.
                if (strlen($word) > 3 ? str_contains($name, $word) : in_array($name, [$word, $word.'grubu'])) {
                    return $source;
                }
            }
        }

        return 'none';
    }

    /** @return array{value_id:?string,text:string}|null */
    private function attribute(array $attribute, MarketplaceCategories $mapping, Products $product, string $brand): ?array
    {
        $rules = $mapping->rules ?? [];
        $source = self::source($attribute, $rules);
        $own = match ($source) {
            'color' => $product->color,
            'size' => $product->age,
            'gender' => $product->gender,
            'brand' => $brand,
            'fixed' => $rules[$attribute['id']]['value'] ?? null,
            default => null,
        };

        if ((string) $own === '') {
            if (! $attribute['required']) {
                return null;
            }

            throw new MarketplaceException(isset(self::SOURCES[$source])
                ? self::SOURCES[$source][0].' yazılmamış, '.$this->marketplace->name.' "'.$attribute['name'].'" bilgisini zorunlu tutuyor.'
                : '"'.$attribute['name'].'" zorunlu. Kategoriler sekmesinde "'.$mapping->remote_name.'" için değer seçin.');
        }

        $text = $source === 'fixed' ? $own : (string) ($rules[$attribute['id']]['map'][$own] ?? self::label($source, $own));
        $match = $this->match($mapping->remote_id, $attribute, $source === 'gender' && $text === self::label($source, $own) ? self::GENDERS[$own] ?? [$text] : [$text]);

        if ($match === null && $attribute['required']) {
            throw new MarketplaceException('"'.$text.'" için '.$this->marketplace->name.' "'.$attribute['name'].'" karşılığı seçilmedi. Kategoriler sekmesinden seçin.');
        }

        return $match;
    }

    /** Metni pazaryerinin değer listesinde arar; liste dışı değere izin varsa metin olarak gönderir. @return array{value_id:?string,text:string}|null */
    public function match(string $category, array $attribute, array $texts): ?array
    {
        $values = [];
        foreach ($this->driver->values($category, $attribute['id']) as $id => $name) {
            $values[ProductSheet::plain($name)] ??= [(string) $id, $name];
        }
        foreach ($texts as $text) {
            if ($found = $values[ProductSheet::plain($text)] ?? null) {
                return ['value_id' => $found[0], 'text' => $found[1]];
            }
        }

        return $attribute['custom'] ? ['value_id' => null, 'text' => mb_substr($texts[0], 0, 100)] : null;
    }

    /** Otomatik bulunan karşılık; eşleme sayfasında gösterilir. */
    public function suggest(string $category, array $attribute, string $source, string $own): ?string
    {
        return $this->match($category, $attribute, $source === 'gender' ? self::GENDERS[$own] ?? [$own] : [self::label($source, $own)])['text'] ?? null;
    }

    public static function label(string $source, string $own): string
    {
        return match ($source) {
            'color' => config("store.colors.$own.0", $own),
            'gender' => Products::genders()[$own] ?? $own,
            default => $own,
        };
    }

    /** @return string[] önce seçeneğin kendi fotoğrafı, sonra ürünün diğerleri */
    private function images(Products $product, Products $main): array
    {
        $photos = collect([$product->photo])->concat($product->color === $main->color ? [$main->photo] : [])->concat($main->images->pluck('photo'))->filter()->unique()->values();
        if ($photos->isEmpty()) {
            throw new MarketplaceException('Ürünün fotoğrafı yok.');
        }

        $urls = $photos->map(fn ($photo) => upload_url($photo))->all();
        if ($this->driver->remoteImages && ! preg_match('#^https://(?!localhost|127\.)[^/]+(?<!\.test|\.localhost)(/|$)#', $urls[0])) {
            throw new MarketplaceException($this->marketplace->name.' fotoğrafları sitenizden indirir. Site internette https adresiyle yayına alınınca ürün gönderilir.');
        }

        return $urls;
    }
}
