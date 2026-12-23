<?php

namespace App\Services;

use App\Models\Categories;
use App\Models\Prices;
use App\Models\ProductImages;
use App\Models\Products;
use App\Models\SubCategories;
use App\Support\RemoteImage;
use App\Support\Uploads;
use App\Support\Xlsx;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ürünlerin Excel ile dışa ve içe aktarımı. Her satır bir renk/beden seçeneğidir; aynı ürün kodunu taşıyan satırlar tek üründür.
 * Dosyada bulunmayan sütuna ve boş hücreye dokunulmaz; stok listesi ile ürün listesi aynı yoldan okunur.
 */
class ProductSheet
{
    /** alan => [başlık, kabul edilen diğer başlıklar] */
    private const COLUMNS = [
        'code' => ['Ürün Kodu', 'kod', 'model kodu', 'stok kodu', 'sku'],
        'name' => ['Ürün Adı', 'ürün ismi', 'ad', 'isim', 'başlık'],
        'barcode' => ['Barkod', 'ean', 'gtin'],
        'category' => ['Kategori', 'ana kategori'],
        'sub_category' => ['Alt Kategori'],
        'brand' => ['Marka'],
        'gender' => ['Cinsiyet'],
        'color' => ['Renk'],
        'size' => ['Beden', 'numara', 'boyut', 'yaş'],
        'stock' => ['Stok', 'stok adedi', 'adet', 'miktar'],
        'sale_price' => ['Satış Fiyatı', 'fiyat', 'satış'],
        'list_price' => ['İndirimsiz Fiyat', 'liste fiyatı', 'piyasa fiyatı'],
        'purchase_price' => ['Alış Fiyatı', 'maliyet', 'alış'],
        'vat_rate' => ['KDV', 'kdv oranı'],
        'status' => ['Durum', 'satış durumu'],
        'short_description' => ['Kısa Açıklama'],
        'description' => ['Açıklama'],
        'image1' => ['Görsel 1', 'görsel', 'resim', 'resim 1'],
        'image2' => ['Görsel 2', 'resim 2'],
        'image3' => ['Görsel 3', 'resim 3'],
        'image4' => ['Görsel 4', 'resim 4'],
        'image5' => ['Görsel 5', 'resim 5'],
    ];

    private const STOCK_COLUMNS = ['code', 'barcode', 'name', 'color', 'size', 'stock', 'sale_price', 'list_price', 'status'];

    /** Ürünün bütün seçeneklerinde ortak olan alanlar. */
    private const SHARED = ['name', 'category', 'sub_category', 'brand', 'gender', 'sale_price', 'list_price', 'purchase_price', 'vat_rate', 'status', 'short_description', 'description'];

    /** @var array<string,array> kod => ürün ve seçenekleri */
    private array $products = [];

    /** @var array<string,array{0:string,1:string}> barkod => [kod, seçenek anahtarı] */
    private array $barcodes = [];

    private array $categories = [];

    private array $newCategories = [];

    private bool $creates = false;

    /** @param string $type products, stock veya template */
    public function export(string $type): string
    {
        $fields = $type === 'stock' ? self::STOCK_COLUMNS : array_keys(self::COLUMNS);
        $headers = array_map(fn ($f) => $f === 'size' ? setting('size_label') : self::COLUMNS[$f][0], $fields);
        $column = fn ($field) => array_search($field, $fields);
        $choices = [
            $column('color') => array_column(config('store.colors'), 0),
            $column('status') => ['Açık', 'Kapalı'],
        ];
        if ($type !== 'stock') {
            $choices[$column('gender')] = array_values(Products::genders());
            $choices[$column('category')] = Categories::orderBy('rating')->pluck('name')->all();
            $choices[$column('sub_category')] = SubCategories::orderBy('rating')->pluck('name')->unique()->values()->all();
        }
        ksort($choices);

        return Xlsx::write($type === 'stock' ? 'Stok ve Fiyat' : 'Ürünler', $headers, $type === 'template' ? $this->examples($fields) : $this->rows($fields), $choices,
            [$column('code'), $column('barcode'), $column('size')]);
    }

    private function examples(array $fields): array
    {
        $category = Categories::orderBy('rating')->value('name') ?? 'Giyim';
        $base = ['code' => 'ORNEK-1', 'name' => 'Örnek Tişört (bu satırları silin)', 'category' => $category, 'gender' => 'Unisex', 'sale_price' => 299.9, 'list_price' => 399.9, 'purchase_price' => 120, 'vat_rate' => 10,
            'status' => 'Kapalı', 'short_description' => 'Kısa tanıtım', 'description' => 'Uzun açıklama', 'image1' => ''];

        return array_map(fn ($row) => array_map(fn ($f) => ($row + $base)[$f] ?? null, $fields), [
            ['color' => 'Beyaz', 'size' => 'S', 'stock' => 10, 'barcode' => '8690000000011'],
            ['color' => 'Beyaz', 'size' => 'M', 'stock' => 12, 'barcode' => '8690000000028'],
            ['color' => 'Siyah', 'size' => 'M', 'stock' => 8, 'barcode' => '8690000000035'],
        ]);
    }

    private function rows(array $fields): iterable
    {
        foreach (Products::with('price', 'category', 'sub_category', 'variants', 'images')->whereNull('parent_id')->orderBy('id')->lazy(200) as $main) {
            foreach (collect([$main])->concat($main->variants) as $product) {
                $images = collect([$product->photo])->concat($product->is($main) ? $main->images->pluck('photo') : [])->filter()->values();
                $values = [
                    'code' => $main->code, 'name' => $main->name, 'barcode' => $product->barcode, 'category' => $main->category?->name, 'sub_category' => $main->sub_category?->name,
                    'brand' => $main->brand, 'gender' => $main->gender_text, 'color' => config("store.colors.$product->color.0", $product->color), 'size' => $product->age, 'stock' => $product->stock,
                    'sale_price' => $main->price?->sale_price, 'list_price' => $main->price?->list_price, 'purchase_price' => $main->price?->purchase_price ?: null, 'vat_rate' => $main->vat_rate,
                    'status' => $main->status ? 'Açık' : 'Kapalı', 'short_description' => $main->short_description, 'description' => $main->description,
                ];
                foreach ([1, 2, 3, 4, 5] as $n) {
                    $values["image$n"] = isset($images[$n - 1]) ? upload_url($images[$n - 1]) : null;
                }

                yield array_map(fn ($f) => $values[$f], $fields);
            }
        }
    }

    /** Dosyayı okur, başlıkları alanlara eşler. @return array{fields:string[],rows:array<int,array<string,string>>} */
    public function parse(string $path): array
    {
        $rows = Xlsx::read($path);
        $header = self::header($rows);
        $names = [self::plain((string) setting('size_label')) => 'size'];
        foreach (self::COLUMNS as $field => $labels) {
            foreach ($labels as $label) {
                $names[self::plain($label)] ??= $field;
            }
        }

        $fields = [];
        foreach ($header ?? [] as $i => $title) {
            $field = $names[self::plain($title)] ?? null;
            if ($field && ! in_array($field, $fields)) {
                $fields[$i] = $field;
            }
        }

        if (! array_intersect(['code', 'barcode'], $fields)) {
            throw new DomainException('İlk satırda "Ürün Kodu" veya "Barkod" başlığı bulunamadı. Buradan indirdiğiniz dosyayı kullanın.');
        }
        if (count($fields) < 2) {
            throw new DomainException('Güncellenecek sütun bulunamadı. Başlıkları değiştirmeden kullanın.');
        }
        if (! $rows) {
            throw new DomainException('Dosyada ürün satırı yok.');
        }

        return ['fields' => array_values($fields), 'rows' => array_filter(array_map(function ($cells) use ($fields) {
            $row = [];
            foreach ($fields as $i => $field) {
                if (isset($cells[$i])) {
                    $row[$field] = $cells[$i];
                }
            }

            return $row;
        }, $rows))];
    }

    /** Dosyanın ne yapacağını hiçbir şeyi değiştirmeden çıkarır. @return array{rows:array,counts:array,categories:string[]} */
    public function preview(array $sheet): array
    {
        $this->load($sheet['fields']);
        $rows = [];
        $counts = ['new' => 0, 'variant' => 0, 'update' => 0, 'same' => 0, 'error' => 0];
        foreach ($sheet['rows'] as $line => $row) {
            $plan = $this->plan($row);
            $counts[$plan['type']]++;
            if ($plan['type'] !== 'same') {
                $rows[] = ['line' => $line, 'code' => $plan['code'] ?? $row['code'] ?? $row['barcode'] ?? '', 'title' => $plan['title'] ?? $row['name'] ?? '', 'type' => $plan['type'], 'text' => $plan['text']];
            }
        }

        return ['rows' => $rows, 'counts' => $counts, 'categories' => array_values($this->newCategories)];
    }

    /**
     * Satırları süre dolana kadar uygular; kalan, sonraki istekte sürer. Hatalı satır atlanır.
     *
     * @return array{next:int,done:int,errors:string[]}
     */
    public function apply(array $sheet, int $offset, int $seconds = 12): array
    {
        $this->load($sheet['fields']);
        $until = microtime(true) + $seconds;
        $lines = array_keys($sheet['rows']);
        $result = ['next' => $offset, 'done' => 0, 'errors' => []];

        for (; $result['next'] < count($lines) && ($result['next'] === $offset || microtime(true) < $until); $result['next']++) {
            $line = $lines[$result['next']];
            $plan = $this->plan($sheet['rows'][$line]);
            if ($plan['type'] === 'error') {
                $result['errors'][] = "Satır $line: ".$plan['text'];
            } elseif ($plan['type'] !== 'same') {
                $plan['product'] = DB::transaction(fn () => $this->write($plan));
                $result['done']++;
                foreach ($this->photos($plan) as $error) {
                    $result['errors'][] = "Satır $line: $error";
                }
            }
        }

        return $result;
    }

    /** İlk dolu satırı listeden çıkarır; satır numaraları korunur. */
    private static function header(array &$rows): ?array
    {
        $first = array_key_first($rows);
        $header = $rows[$first] ?? null;
        unset($rows[$first]);

        return $header;
    }

    private function load(array $fields): void
    {
        $this->creates = in_array('name', $fields) && in_array('sale_price', $fields);
        $this->products = $this->barcodes = $this->categories = $this->newCategories = [];

        foreach (Categories::get() as $category) {
            $this->categories[self::plain($category->name)] = ['id' => $category->id, 'name' => $category->name, 'subs' => []];
        }
        $byId = array_flip(array_map(fn ($c) => $c['id'], $this->categories));
        foreach (SubCategories::get() as $sub) {
            if (isset($byId[$sub->category_id])) {
                $this->categories[$byId[$sub->category_id]]['subs'][self::plain($sub->name)] = ['id' => $sub->id, 'name' => $sub->name];
            }
        }

        $mains = Products::with('price')->whereNull('parent_id')->get()->keyBy('id');
        foreach ($mains as $main) {
            $this->products[self::code($main->code)] = ['id' => $main->id, 'code' => $main->code, 'variants' => [], 'seen' => [], 'values' => [
                'name' => $main->name, 'category' => $main->category_id, 'sub_category' => $main->sub_category_id, 'brand' => $main->brand, 'gender' => $main->gender,
                'sale_price' => $main->price?->sale_price, 'list_price' => $main->price?->list_price, 'purchase_price' => $main->price?->purchase_price, 'vat_rate' => $main->vat_rate,
                'status' => $main->status, 'short_description' => $main->short_description, 'description' => $main->description,
            ]];
        }
        foreach (Products::orderBy('id')->get(['id', 'parent_id', 'code', 'color', 'age', 'stock', 'barcode']) as $product) {
            $main = $mains[$product->parent_id ?? $product->id] ?? null;
            if ($main) {
                $code = self::code($main->code);
                $key = self::variant($product->color, $product->age);
                $this->products[$code]['variants'][$key] = ['id' => $product->id, 'color' => $product->color, 'size' => $product->age, 'stock' => $product->stock, 'barcode' => $product->barcode];
                if ($product->barcode) {
                    $this->barcodes[$product->barcode] = [$code, $key];
                }
            }
        }
    }

    /** Satırın hangi ürünü nasıl değiştireceğini bulur; sonraki satırlar için bellekteki durumu da günceller. */
    private function plan(array $row): array
    {
        try {
            return $this->resolve($row, $this->clean($row));
        } catch (DomainException $e) {
            return ['type' => 'error', 'text' => $e->getMessage()];
        }
    }

    private function resolve(array $row, array $value): array
    {
        $barcode = $value['barcode'] ?? null;
        $code = isset($value['code']) ? self::code($value['code']) : ($this->barcodes[$barcode][0] ?? null);
        if (! $code) {
            throw new DomainException($barcode ? "$barcode barkodlu ürün bulunamadı. Yeni ürün için ürün kodu da yazın." : 'Ürün kodu boş.');
        }

        $product = $this->products[$code] ?? null;
        $key = $this->locate($product, $code, $value, $barcode);

        if ($barcode && isset($this->barcodes[$barcode]) && $this->barcodes[$barcode] !== [$code, $key]) {
            throw new DomainException("$barcode barkodu başka bir üründe veya seçenekte kullanılıyor.");
        }

        $isNew = ! $product;
        $isVariant = $product && ! isset($product['variants'][$key]);
        if ($isNew || $isVariant) {
            if (! $this->creates || ! isset($value['name'], $value['sale_price'])) {
                throw new DomainException($isNew ? 'Bu kodla ürün yok. Eklemek için ürün adı ve satış fiyatı da gerekli.' : 'Bu renk ve '.mb_strtolower(setting('size_label')).' üründe yok. Eklemek için ürün adı ve satış fiyatı da gerekli.');
            }
            if ($isNew && ! isset($value['category'])) {
                throw new DomainException('Yeni ürün için kategori gerekli.');
            }
        }

        $shared = array_intersect_key($value, array_flip(self::SHARED));
        if ($shared) {
            $shared = $this->shared($product, $shared, $value);
        }
        $old = $product['variants'][$key] ?? [];
        $own = array_filter(['stock' => $value['stock'] ?? ($old ? null : 0), 'barcode' => $barcode], fn ($v, $k) => $v !== null && ($old[$k] ?? null) !== $v, ARRAY_FILTER_USE_BOTH);
        $changed = $isNew ? $shared : array_filter($shared, fn ($v, $k) => ! self::equal($product['values'][$k], $v), ARRAY_FILTER_USE_BOTH);
        $images = $this->images($row);

        $type = $isNew ? 'new' : ($isVariant ? 'variant' : ($own || $changed || $images ? 'update' : 'same'));
        $plan = [
            'type' => $type, 'code' => $value['code'] ?? $product['code'], 'title' => $value['name'] ?? $product['values']['name'],
            'key' => $code, 'variant' => $key, 'color' => $value['color'] ?? $old['color'] ?? null, 'size' => $value['size'] ?? $old['size'] ?? null,
            'own' => $own, 'shared' => $changed, 'images' => $images,
        ];
        $plan['text'] = $this->describe($plan, $product, $old);

        // Dosyanın devamındaki satırlar bu satır uygulanmış gibi değerlendirilir.
        $this->products[$code] ??= ['id' => null, 'code' => $plan['code'], 'variants' => [], 'seen' => [], 'values' => array_fill_keys(self::SHARED, null)];
        $this->products[$code]['values'] = array_replace($this->products[$code]['values'], $changed);
        $this->products[$code]['seen'] += $shared;
        $this->products[$code]['variants'][$key] = array_replace(['id' => null, 'color' => $plan['color'], 'size' => $plan['size'], 'stock' => 0, 'barcode' => null], $old, $own);
        if ($barcode) {
            unset($this->barcodes[$old['barcode'] ?? '']);
            $this->barcodes[$barcode] = [$code, $key];
        }

        return $plan;
    }

    /** Satırın ürünün hangi seçeneğine ait olduğunu bulur. */
    private function locate(?array $product, string $code, array $value, ?string $barcode): string
    {
        $named = isset($value['color']) || isset($value['size']);
        $known = $this->barcodes[$barcode] ?? null;

        if ($known && $known[0] === $code && ! $named) {
            return $known[1];
        }
        if (! $product || $named) {
            $key = self::variant($value['color'] ?? null, $value['size'] ?? null);

            // Yalnızca beden veya yalnızca renk yazılmışsa tek karşılığı olan seçenek kabul edilir.
            if ($product && ! isset($product['variants'][$key])) {
                $matches = array_filter($product['variants'], fn ($v) => (! isset($value['color']) || $v['color'] === $value['color']) && (! isset($value['size']) || self::plain((string) $v['size']) === self::plain($value['size']))
                    && ! (isset($value['color'], $value['size'])));
                if (count($matches) === 1) {
                    return array_key_first($matches);
                }
            }

            return $key;
        }
        if (count($product['variants']) === 1 || ! isset($value['stock']) && ! $barcode) {
            return array_key_first($product['variants']);
        }

        throw new DomainException('Bu ürünün '.count($product['variants']).' seçeneği var. Renk ve '.mb_strtolower(setting('size_label')).' ya da barkod yazın.');
    }

    /** Hücreleri doğrular ve veritabanındaki biçime çevirir. */
    private function clean(array $row): array
    {
        $value = [];
        foreach (['code' => 50, 'name' => 191, 'brand' => 100, 'size' => 50, 'short_description' => 500, 'description' => 60000] as $field => $max) {
            if (isset($row[$field])) {
                if (mb_strlen($row[$field]) > $max) {
                    throw new DomainException(self::COLUMNS[$field][0]." en çok $max karakter olabilir.");
                }
                $value[$field] = $row[$field];
            }
        }

        if (isset($row['barcode'])) {
            $value['barcode'] = preg_replace('/\s+/', '', $row['barcode']);
            if (! preg_match('/^[\p{L}\p{N}._\-]{1,40}$/u', $value['barcode'])) {
                throw new DomainException('Barkod en çok 40 karakter olmalı; harf, rakam, nokta, tire ve alt çizgi içerebilir.');
            }
        }
        if (isset($row['color'])) {
            $value['color'] = $this->option($row['color'], array_map(fn ($c) => $c[0], config('store.colors'))) ?? throw new DomainException('"'.$row['color'].'" rengi tanımlı değil. Listeden bir renk seçin.');
        }
        if (isset($row['gender'])) {
            $value['gender'] = $this->option($row['gender'], Products::genders() + ['Kadın' => 'Kadın', 'Kız' => 'Kız']);
            $value['gender'] = ['Kadın' => 'female', 'Kız' => 'female'][$value['gender']] ?? $value['gender'] ?? throw new DomainException('Cinsiyet "'.implode('", "', Products::genders()).'" değerlerinden biri olmalı.');
        }
        if (isset($row['status'])) {
            $value['status'] = match (self::plain($row['status'])) {
                'acik', 'aktif', 'evet', '1', 'satista' => 1,
                'kapali', 'pasif', 'hayir', '0' => 0,
                default => throw new DomainException('Durum "Açık" veya "Kapalı" olmalı.'),
            };
        }
        if (isset($row['stock'])) {
            $stock = self::number($row['stock']);
            if ($stock === null || $stock < 0 || $stock > 1000000 || floor($stock) !== $stock) {
                throw new DomainException('Stok sıfır veya daha büyük bir tam sayı olmalı ("'.$row['stock'].'").');
            }
            $value['stock'] = (int) $stock;
        }
        foreach (['sale_price' => 0.01, 'list_price' => 0, 'purchase_price' => 0] as $field => $min) {
            if (isset($row[$field])) {
                $price = self::number($row[$field]);
                if ($price === null || $price < $min || $price > 9999999) {
                    throw new DomainException(self::COLUMNS[$field][0].' okunamadı ("'.$row[$field].'").');
                }
                $value[$field] = round($price, 2);
            }
        }
        if (isset($row['vat_rate'])) {
            $vat = self::number(str_replace('%', '', $row['vat_rate']));
            // Yüzde biçimli hücre 0,2 olarak gelir.
            $vat = $vat !== null && $vat > 0 && $vat < 1 ? round($vat * 100, 2) : $vat;
            if (! in_array($vat, [0.0, 1.0, 10.0, 20.0], true)) {
                throw new DomainException('KDV 0, 1, 10 veya 20 olmalı.');
            }
            $value['vat_rate'] = (int) $vat;
        }
        foreach (['category', 'sub_category'] as $field) {
            if (isset($row[$field])) {
                $value[$field] = mb_substr($row[$field], 0, 100);
            }
        }
        if (isset($value['sub_category']) && ! isset($value['category']) && ! isset($value['code'])) {
            throw new DomainException('Alt kategoriyi değiştirmek için kategori de yazın.');
        }

        return $value;
    }

    /** Ortak alanlar aynı ürünün satırlarında çelişemez; kategori adları kimliğe çevrilir. */
    private function shared(?array $product, array $shared, array $value): array
    {
        if (isset($shared['category']) || isset($shared['sub_category'])) {
            $categoryKey = isset($shared['category']) ? self::plain($shared['category']) : null;
            if (! $categoryKey) {
                $categoryKey = collect($this->categories)->search(fn ($c) => in_array($product['values']['category'] ?? null, array_filter([$c['id'], $c['ref'] ?? null]), true));
                if (! $categoryKey) {
                    throw new DomainException('Alt kategori için kategori de yazın.');
                }
            }
            if (! isset($this->categories[$categoryKey])) {
                $this->categories[$categoryKey] = ['id' => null, 'name' => $shared['category'], 'subs' => []];
                $this->newCategories[$categoryKey] = $shared['category'];
            }
            $category = &$this->categories[$categoryKey];
            // Henüz kaydı olmayan kategori adıyla taşınır, yazılırken oluşturulur. Karşılaştırmalar için dosya boyunca aynı değer kalır.
            $shared['category'] = $category['ref'] ??= $category['id'] ?? 'yeni:'.$categoryKey;
            if (isset($shared['sub_category'])) {
                $subKey = self::plain($shared['sub_category']);
                if (! isset($category['subs'][$subKey])) {
                    $category['subs'][$subKey] = ['id' => null, 'name' => $shared['sub_category']];
                    $this->newCategories["$categoryKey/$subKey"] = $category['name'].' > '.$shared['sub_category'];
                }
                $shared['sub_category'] = $category['subs'][$subKey]['ref'] ??= $category['subs'][$subKey]['id'] ?? "yeni:$categoryKey/$subKey";
            }
            unset($category);
        }

        foreach ($shared as $field => $new) {
            if (isset($product['seen'][$field]) && ! self::equal($product['seen'][$field], $new)) {
                throw new DomainException(self::COLUMNS[$field][0].' ürünün bütün satırlarında aynı olmalı; önceki satırda farklı yazılmış.');
            }
        }

        $sale = $value['sale_price'] ?? $product['values']['sale_price'] ?? null;
        $list = $value['list_price'] ?? $product['values']['list_price'] ?? null;
        if (isset($value['list_price']) && $value['list_price'] <= $sale) {
            // İndirim yoksa üstü çizili fiyat gösterilmez.
            $shared['list_price'] = null;
        } elseif (isset($value['sale_price']) && $list && $list <= $sale) {
            $shared['list_price'] = null;
        }

        return $shared;
    }

    /** Kendi sitemizin adresi "değişmedi" demektir. @return string[] */
    private function images(array $row): array
    {
        $images = [];
        foreach ([1, 2, 3, 4, 5] as $n) {
            if (isset($row["image$n"]) && ! str_starts_with($row["image$n"], asset('uploads/'))) {
                if (! preg_match('#^https?://\S+$#i', $row["image$n"])) {
                    throw new DomainException("Görsel $n bir internet adresi olmalı (https://...).");
                }
                $images[$n] = $row["image$n"];
            }
        }

        return $images;
    }

    private function describe(array $plan, ?array $product, array $old): string
    {
        $variant = collect([config('store.colors.'.$plan['color'].'.0'), $plan['size']])->filter()->implode(' / ');
        $parts = [];
        if ($plan['type'] === 'new' || $plan['type'] === 'variant') {
            $parts[] = ($plan['type'] === 'new' ? 'Yeni ürün' : 'Yeni seçenek').($variant ? ": $variant" : '');
            $parts[] = 'stok '.($plan['own']['stock'] ?? 0);
            if (isset($plan['shared']['sale_price'])) {
                $parts[] = money($plan['shared']['sale_price']).' ₺';
            }
        } else {
            if ($variant) {
                $parts[] = $variant;
            }
            if (isset($plan['own']['stock'])) {
                $parts[] = 'stok '.$old['stock'].' yerine '.$plan['own']['stock'];
            }
            foreach ($plan['shared'] as $field => $new) {
                $label = mb_strtolower(strtr(self::COLUMNS[$field][0], ['İ' => 'i', 'I' => 'ı']));
                $before = $product['values'][$field] ?? null;
                $parts[] = match (true) {
                    str_ends_with($field, '_price') => $label.' '.($before ? money($before).' ₺' : 'boş').' yerine '.($new ? money($new).' ₺' : 'boş'),
                    $field === 'status' => $new ? 'satışa açılacak' : 'satışa kapanacak',
                    default => "$label değişecek",
                };
            }
            if (isset($plan['own']['barcode'])) {
                $parts[] = 'barkod '.$plan['own']['barcode'];
            }
        }
        if ($plan['images']) {
            $parts[] = count($plan['images']).' görsel indirilecek';
        }

        return implode(', ', $parts);
    }

    private function write(array $plan): Products
    {
        $state = &$this->products[$plan['key']];
        $shared = $this->withCategories($plan['shared']);
        $columns = array_intersect_key($shared, array_flip(['name', 'brand', 'gender', 'vat_rate', 'status']))
            + array_filter(['category_id' => $shared['category'] ?? null, 'sub_category_id' => $shared['sub_category'] ?? null]);
        if (isset($columns['category_id']) && ! isset($columns['sub_category_id'])) {
            $columns['sub_category_id'] = null;
        }
        $texts = array_intersect_key($shared, array_flip(['short_description', 'description']));
        $prices = array_intersect_key($shared, array_flip(['sale_price', 'list_price', 'purchase_price']));
        $own = ['color' => $plan['color'], 'age' => $plan['size']] + $plan['own'];

        if (! $state['id']) {
            $price = Prices::create($prices + ['purchase_price' => 0, 'product_id' => 0]);
            $product = Products::create($own + $texts + $columns + ['code' => $plan['code'], 'price_id' => $price->id, 'status' => 1]);
            $price->update(['product_id' => $product->id]);
            $state['id'] = $product->id;
        } else {
            $main = Products::lockForUpdate()->findOrFail($state['id']);
            if ($columns) {
                Products::whereKey($main->id)->orWhere('parent_id', $main->id)->update($columns);
            }
            if ($texts) {
                $main->update($texts);
            }
            if ($prices) {
                Prices::whereKey($main->price_id)->update($prices);
            }
            $main->refresh();
            $id = $state['variants'][$plan['variant']]['id'];
            if ($id) {
                $product = Products::findOrFail($id);
                if ($plan['own']) {
                    $product->update($plan['own']);
                }
            } else {
                $photo = Products::where(fn ($q) => $q->where('parent_id', $main->id)->orWhere('id', $main->id))->where('color', $plan['color'])->whereNotNull('photo')->value('photo') ?? $main->photo;
                $product = Products::create($own + $main->only('name', 'code', 'brand', 'vat_rate', 'category_id', 'sub_category_id', 'gender', 'price_id', 'status')
                    + ['parent_id' => $main->id, 'photo' => $plan['images'] ? null : Uploads::copy($photo)]);
            }
        }

        $state['variants'][$plan['variant']]['id'] = $product->id;

        return $product;
    }

    private function withCategories(array $shared): array
    {
        if (is_string($shared['category'] ?? null)) {
            $key = Str::after($shared['category'], 'yeni:');
            $category = &$this->categories[$key];
            $category['id'] ??= Categories::create(['name' => $category['name'], 'slug' => self::slug(Categories::class, $category['name']), 'rating' => (int) Categories::max('rating') + 1])->id;
            $shared['category'] = $category['id'];
            unset($category);
        }
        if (is_string($shared['sub_category'] ?? null)) {
            [$key, $subKey] = explode('/', Str::after($shared['sub_category'], 'yeni:'));
            $sub = &$this->categories[$key]['subs'][$subKey];
            $sub['id'] ??= SubCategories::create(['category_id' => $this->categories[$key]['id'], 'name' => $sub['name'], 'slug' => self::slug(SubCategories::class, $sub['name']), 'rating' => (int) SubCategories::max('rating') + 1])->id;
            $shared['sub_category'] = $sub['id'];
        }

        return $shared;
    }

    private static function slug(string $model, string $name): string
    {
        $slug = $base = Str::slug($name, language: 'tr') ?: 'kategori';
        for ($n = 2; $model::where('slug', $slug)->exists(); $n++) {
            $slug = "$base-$n";
        }

        return $slug;
    }

    /** İlk görsel seçeneğin fotoğrafıdır, diğerleri ürünün ek fotoğraflarının yerini alır. İndirme hatası ürünü geri almaz. @return string[] */
    private function photos(array $plan): array
    {
        $product = $plan['product'];
        $mainId = $product->parent_id ?: $product->id;
        $errors = $extra = [];
        foreach ($plan['images'] as $n => $url) {
            try {
                $path = RemoteImage::store($url, 'products');
                if ($n === 1) {
                    Uploads::delete($product->photo);
                    $product->update(['photo' => $path]);
                } else {
                    $extra[] = $path;
                }
            } catch (DomainException $e) {
                $errors[] = "Görsel $n: ".$e->getMessage().'.';
            }
        }

        if ($extra) {
            foreach (ProductImages::where('product_id', $mainId)->get() as $image) {
                Uploads::delete($image->photo);
                $image->delete();
            }
            foreach ($extra as $sort => $path) {
                ProductImages::create(['product_id' => $mainId, 'photo' => $path, 'sort' => $sort]);
            }
        }

        return $errors;
    }

    private function option(string $text, array $options): ?string
    {
        foreach ($options as $key => $label) {
            if (in_array(self::plain($text), [self::plain((string) $key), self::plain($label)], true)) {
                return (string) $key;
            }
        }

        return null;
    }

    /** "1.299,90", "1.500", "1299.90", "1,299.90" ve "299,9 ₺" okunur. */
    public static function number(string $text): ?float
    {
        $text = preg_replace('/[^\d.,\-]/u', '', $text);
        $comma = strrpos($text, ',');
        $dot = strrpos($text, '.');
        if ($comma !== false && $dot !== false) {
            $text = $comma > $dot ? str_replace(['.', ','], ['', '.'], $text) : str_replace(',', '', $text);
        } elseif ($comma !== false) {
            $text = str_replace(',', '.', $text);
        } elseif (preg_match('/^[1-9]\d{0,2}(\.\d{3})+$/', $text)) {
            $text = str_replace('.', '', $text);
        }

        return is_numeric($text) ? (float) $text : null;
    }

    /** Karşılaştırma için: küçük harf, Türkçe karaktersiz, yalnızca harf ve rakam. */
    public static function plain(string $text): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii(str_replace(['İ', 'ı', 'I'], ['i', 'i', 'i'], $text), 'tr')));
    }

    private static function code(string $code): string
    {
        return mb_strtolower(trim($code));
    }

    private static function variant(?string $color, ?string $size): string
    {
        return $color.'|'.mb_strtolower(trim((string) $size));
    }

    private static function equal(mixed $a, mixed $b): bool
    {
        return is_numeric($a) && is_numeric($b) ? abs($a - $b) < 0.005 : (string) $a === (string) $b;
    }
}
