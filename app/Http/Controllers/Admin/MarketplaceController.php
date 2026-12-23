<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bookings;
use App\Models\Categories;
use App\Models\MarketplaceCategories;
use App\Models\MarketplaceListings;
use App\Models\Marketplaces;
use App\Models\Products;
use App\Models\SubCategories;
use App\Services\Marketplaces\Drivers\Demo;
use App\Services\Marketplaces\ListingBuilder;
use App\Services\Marketplaces\MarketplaceException;
use App\Services\Marketplaces\MarketplaceSync;
use App\Services\ProductSheet;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MarketplaceController extends Controller
{
    public function __construct(private MarketplaceSync $sync) {}

    public function index()
    {
        // Zamanlanmış görev kurulmamışsa eşitleme panel açıldıkça yürür.
        defer(fn () => $this->sync->refreshDue());

        $saved = Marketplaces::get()->keyBy('driver');

        return view('admin.marketplaces.index', [
            'marketplaces' => collect(Marketplaces::drivers())->map(fn ($d, $key) => $saved[$key] ?? new Marketplaces(['driver' => $key])),
            'states' => MarketplaceListings::selectRaw('marketplace_id, state, sent_open, COUNT(*) as total')->where('enabled', true)->groupBy('marketplace_id', 'state', 'sent_open')->get()
                ->groupBy('marketplace_id')->map(fn ($rows) => $rows->groupBy('shown_state')->map->sum('total')),
            'orders' => Bookings::whereNotNull('marketplace_id')->whereIn('status', [Bookings::RECEIVED, Bookings::PREPARING])->selectRaw('marketplace_id, COUNT(*) as total')->groupBy('marketplace_id')->pluck('total', 'marketplace_id'),
        ]);
    }

    public function connection(string $driver)
    {
        return view('admin.marketplaces.connection', ['marketplace' => $this->find($driver), 'definition' => Marketplaces::drivers()[$driver]]);
    }

    public function save(Request $request, string $driver)
    {
        $marketplace = $this->find($driver);
        $definition = Marketplaces::drivers()[$driver];

        $request->merge(['options' => array_map(fn ($v) => is_string($v) ? str_replace(',', '.', trim($v)) : $v, (array) $request->input('options'))]);
        $rules = ['credentials' => 'nullable|array', 'credentials.*' => 'nullable|string|max:250'];
        $labels = [];
        foreach ($definition['options'] as $key => [$label, , , $rule]) {
            $rules["options.$key"] = $rule;
            $labels["options.$key"] = $label;
        }
        $input = $request->validate($rules, [], $labels);

        // Gizli alan forma basılmaz; boş bırakılırsa kayıtlı olan kalır.
        $credentials = [];
        foreach ($definition['fields'] as $field => [, $secret]) {
            $value = trim((string) ($input['credentials'][$field] ?? ''));
            $credentials[$field] = $value === '' && $secret ? ($marketplace->secrets[$field] ?? '') : $value;
        }
        $wanted = $request->boolean('active');
        $marketplace->fill(['credentials' => array_filter($credentials, fn ($v) => $v !== '') ?: null, 'options' => $input['options'], 'active' => false, 'error' => null])->save();

        if ($wanted) {
            try {
                $marketplace->driver()->test();
            } catch (MarketplaceException $e) {
                return back()->with('error_message', 'Bilgiler kaydedildi ama bağlantı kurulamadı: '.$e->getMessage());
            }
            $marketplace->update(['active' => true, 'orders_from' => $marketplace->orders_from ?? now()]);
            $this->sync->resend($marketplace);
            $this->later($marketplace);
        }

        return back()->with('success_message', $wanted ? 'Bağlantı çalışıyor. Bundan sonra stok, fiyat ve siparişler kendiliğinden eşitlenir.' : 'Bilgiler kaydedildi, eşitleme kapalı');
    }

    public function action(string $driver, string $action)
    {
        $marketplace = $this->find($driver, true);
        $remote = $marketplace->driver();

        if (in_array($action, ['siparis', 'iade'])) {
            abort_unless($remote instanceof Demo, 404);
            $number = $action === 'siparis' ? $remote->placeOrder() : $remote->placeClaim();
            $this->sync->run($marketplace);

            return $action === 'siparis'
                ? redirect()->route('admin.reports.sales')->with('success_message', "Deneme siparişi geldi (no: $number). Stok mağazadan düşüldü.")
                : redirect()->route('admin.returns')->with('success_message', "Deneme iadesi geldi (sipariş no: $number).");
        }

        if ($action === 'barkod') {
            $products = Products::whereNull('barcode')->get();
            $products->each(fn ($product) => $product->update(['barcode' => $this->barcode($product->id)]));
            $this->retry($marketplace);

            return back()->with('success_message', $products->count().' seçeneğe mağaza içi barkod verildi');
        }

        abort_unless(in_array($action, ['esitle', 'yeniden']), 404);
        if (! $marketplace->active) {
            throw new MarketplaceException('Önce bağlantıyı açın.');
        }
        if ($action === 'yeniden') {
            $this->sync->resend($marketplace);
        } else {
            MarketplaceListings::where('marketplace_id', $marketplace->id)->where('state', 'error')->update(['state' => 'new']);
        }
        if (! $this->sync->run($marketplace, 25)) {
            return back()->with('success_message', 'Eşitleme zaten sürüyor, birazdan biter');
        }
        $error = $marketplace->refresh()->error;

        return back()->with($error ? 'error_message' : 'success_message', $error ?? 'Eşitlendi');
    }

    public function products(Request $request, string $driver)
    {
        $marketplace = $this->find($driver, true);
        defer(fn () => $this->sync->refreshDue());

        $listed = MarketplaceListings::where('marketplace_id', $marketplace->id);
        $mains = fn ($listings) => fn ($q) => $q->whereIn('id', (clone $listings)->select('product_id'))
            ->orWhereIn('id', Products::whereIn('id', (clone $listings)->select('product_id'))->whereNotNull('parent_id')->select('parent_id'));
        $problems = (clone $listed)->where('enabled', true)->where(fn ($q) => $q->whereIn('state', ['error', 'rejected'])->orWhere(fn ($q) => $q->where('state', 'active')->whereNotNull('message')));

        $products = Products::with('price', 'variants', 'category', 'sub_category')->whereNull('parent_id')
            ->when($request->filled('q'), function ($q) {
                $like = '%'.addcslashes(request_text('q'), '%_\\').'%';
                $q->where(fn ($q) => $q->where('code', 'like', $like)->orWhere('name', 'like', $like)->orWhere('barcode', request_text('q')));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')))
            ->when($request->input('show') === 'on', fn ($q) => $q->where($mains((clone $listed)->where('enabled', true))))
            ->when($request->input('show') === 'off', fn ($q) => $q->whereNotIn('id', (clone $listed)->where('enabled', true)->select('product_id')))
            ->when($request->input('show') === 'problem', fn ($q) => $q->where($mains($problems)))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.marketplaces.products', [
            'marketplace' => $marketplace, 'products' => $products, 'categories' => Categories::orderBy('rating')->get(), 'problems' => $problems->count(), 'missing' => Products::whereNull('barcode')->count(),
            'listings' => (clone $listed)->whereIn('product_id', $products->getCollection()->flatMap(fn ($p) => [$p->id, ...$p->variants->modelKeys()]))->get()->keyBy('product_id'),
        ]);
    }

    /** Mağaza içi kullanıma ayrılmış "29" ile başlayan geçerli bir EAN-13. */
    private function barcode(int $id): string
    {
        $digits = '29'.str_pad((string) $id, 10, '0', STR_PAD_LEFT);
        $sum = 0;
        foreach (str_split($digits) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 ? 3 : 1);
        }

        return $digits.(10 - $sum % 10) % 10;
    }

    /** Seçilen ürünleri pazaryerinde satışa açar veya kapatır. */
    public function toggle(Request $request, string $driver)
    {
        $marketplace = $this->find($driver, true);
        $input = $request->validate(['products' => 'required|array|max:100', 'products.*' => 'integer', 'operation' => 'required|in:on,off'], ['products.required' => 'Önce ürün seçin.']);
        $products = Products::whereNull('parent_id')->whereIn('id', $input['products'])->with('variants')->get();

        DB::transaction(function () use ($marketplace, $products, $input) {
            foreach ($products as $main) {
                $all = collect([$main])->concat($main->variants);
                if ($input['operation'] === 'on') {
                    $all->each(fn ($product) => MarketplaceSync::add($marketplace, $product));
                }
                MarketplaceListings::where('marketplace_id', $marketplace->id)->whereIn('product_id', $all->pluck('id'))->update(['enabled' => $input['operation'] === 'on', 'retry_at' => null]);
            }
            // Hiç gönderilmemiş ürün seçimden çıkarılınca iz bırakmaz.
            MarketplaceListings::where('marketplace_id', $marketplace->id)->where('enabled', false)->whereIn('state', ['new', 'error'])->delete();
        });
        $this->later($marketplace);

        return back()->with('success_message', $products->count().($input['operation'] === 'on' ? ' ürün sıraya alındı' : ' ürün satıştan kaldırılıyor').($marketplace->active ? '' : '. Bağlantı açılınca gönderilir.'));
    }

    public function categories(string $driver)
    {
        $marketplace = $this->find($driver, true);
        $counts = Products::whereNull('parent_id')->selectRaw('category_id, sub_category_id, COUNT(*) as total')->groupBy('category_id', 'sub_category_id')->get();

        $rows = [];
        foreach (Categories::with('subCategories')->orderBy('rating')->get() as $category) {
            $rows[] = ['category' => $category, 'sub' => null, 'total' => $counts->where('category_id', $category->id)->sum('total')];
            foreach ($category->subCategories as $sub) {
                $rows[] = ['category' => $category, 'sub' => $sub, 'total' => $counts->where('sub_category_id', $sub->id)->sum('total')];
            }
        }

        return view('admin.marketplaces.categories', [
            'marketplace' => $marketplace, 'rows' => $rows,
            'mappings' => $marketplace->categories()->get()->keyBy(fn ($c) => $c->category_id.'-'.$c->sub_category_id),
        ]);
    }

    public function category(Request $request, string $driver, int $category, int $sub)
    {
        try {
            return $this->mappingPage($request, $driver, $category, $sub);
        } catch (MarketplaceException $e) {
            return redirect()->route('admin.marketplaces.categories', $driver)->with('error_message', $e->getMessage());
        }
    }

    private function mappingPage(Request $request, string $driver, int $category, int $sub)
    {
        $marketplace = $this->find($driver, true);
        [$categoryModel, $subModel] = $this->pair($category, $sub);
        $mapping = $marketplace->categories()->where('category_id', $category)->where('sub_category_id', $sub)->first();
        $remote = $marketplace->driver();
        $builder = new ListingBuilder($marketplace, $remote);
        $search = $request->filled('q') ? request_text('q') : ($mapping ? '' : ($subModel ?? $categoryModel)->name);

        $attributes = [];
        foreach ($mapping ? $remote->attributes($mapping->remote_id) : [] as $attribute) {
            $source = ListingBuilder::source($attribute, $mapping->rules ?? []);
            $rule = $mapping->rules[$attribute['id']] ?? [];
            $values = $source === 'none' && ! $attribute['required'] ? [] : $remote->values($mapping->remote_id, $attribute['id']);
            $attributes[] = $attribute + ['source' => $source, 'value' => $rule['value'] ?? '', 'values' => $values, 'map' => $this->ownValues($category, $sub, $source)
                ->map(fn ($own) => ['own' => $own, 'label' => ListingBuilder::label($source, $own), 'value' => $rule['map'][$own] ?? $builder->suggest($mapping->remote_id, $attribute, $source, $own)])->all()];
        }

        return view('admin.marketplaces.category', [
            'marketplace' => $marketplace, 'category' => $categoryModel, 'sub' => $subModel, 'mapping' => $mapping, 'search' => $search,
            'results' => $search === '' ? [] : $this->search($remote->categories(), $search), 'attributes' => collect($attributes)->sortByDesc('required')->values(),
        ]);
    }

    public function saveCategory(Request $request, string $driver, int $category, int $sub)
    {
        $marketplace = $this->find($driver, true);
        $this->pair($category, $sub);
        $key = ['marketplace_id' => $marketplace->id, 'category_id' => $category, 'sub_category_id' => $sub];
        $back = redirect()->route('admin.marketplaces.category', [$driver, $category, $sub]);

        if ($request->input('operation') === 'delete') {
            MarketplaceCategories::where($key)->delete();

            return redirect()->route('admin.marketplaces.categories', $driver)->with('success_message', 'Eşleme kaldırıldı');
        }

        if ($request->filled('remote_id')) {
            $id = request_text('remote_id');
            $name = $marketplace->driver()->categories()[$id] ?? abort(422);
            MarketplaceCategories::updateOrCreate($key, ['remote_id' => $id, 'remote_name' => mb_substr($name, 0, 300), 'rules' => null]);
            $this->retry($marketplace);

            return $back->with('success_message', 'Kategori seçildi. Aşağıdaki zorunlu bilgileri kontrol edin.');
        }

        $mapping = MarketplaceCategories::where($key)->firstOrFail();
        $input = $request->validate([
            'rules' => 'array', 'rules.*.source' => 'required|in:none,fixed,'.implode(',', array_keys(ListingBuilder::SOURCES)),
            'rules.*.value' => 'nullable|string|max:200', 'rules.*.map' => 'nullable|array', 'rules.*.map.*' => 'nullable|string|max:200',
        ])['rules'] ?? [];
        $remote = $marketplace->driver();
        $builder = new ListingBuilder($marketplace, $remote);
        $rules = $unknown = [];

        foreach ($remote->attributes($mapping->remote_id) as $attribute) {
            if (! $rule = $input[$attribute['id']] ?? null) {
                continue;
            }
            $check = function (?string $text) use ($builder, $mapping, $attribute, &$unknown) {
                if (trim((string) $text) === '') {
                    return null;
                }
                $match = $builder->match($mapping->remote_id, $attribute, [trim($text)]);
                if (! $match) {
                    $unknown[] = '"'.trim($text).'" ('.$attribute['name'].')';
                }

                return $match['text'] ?? null;
            };
            $rules[$attribute['id']] = array_filter([
                'source' => $rule['source'],
                'value' => $rule['source'] === 'fixed' ? $check($rule['value'] ?? null) : null,
                'map' => isset(ListingBuilder::SOURCES[$rule['source']]) ? array_filter(array_map($check, $rule['map'] ?? [])) : null,
            ]);
        }

        $mapping->update(['rules' => $rules]);
        $this->retry($marketplace);

        return $unknown
            ? $back->with('error_message', $marketplace->name.' listesinde bulunmayan değerler kaydedilmedi: '.implode(', ', array_unique($unknown)).'. Kutuya yazınca çıkan listeden seçin.')
            : $back->with('success_message', 'Eşleme kaydedildi, ürünler yeniden denenecek');
    }

    /** Bu kategorideki ürünlerde kullanılan değerler. */
    private function ownValues(int $category, int $sub, string $source)
    {
        $column = ['color' => 'color', 'size' => 'age', 'gender' => 'gender'][$source] ?? null;

        return $column ? Products::where('category_id', $category)->when($sub, fn ($q) => $q->where('sub_category_id', $sub))->whereNotNull($column)->where($column, '!=', '')->distinct()->orderBy($column)->limit(200)->pluck($column) : collect();
    }

    /** Bütün sözcükleri geçen kategoriler, adı en kısa olan önce. */
    private function search(array $categories, string $text): array
    {
        $words = array_filter(array_map(fn ($w) => ProductSheet::plain($w), preg_split('/\s+/', $text)));
        $score = function (string $name) use ($words) {
            $plain = ProductSheet::plain($name);

            return count(array_filter($words, fn ($w) => str_contains($plain, $w)));
        };

        return collect($categories)->map(fn ($name) => ['name' => $name, 'score' => $score($name)])->filter(fn ($c) => $c['score'] > 0)
            ->sortBy(fn ($c) => [-$c['score'], ! Str::contains(ProductSheet::plain(Str::afterLast($c['name'], '>')), $words), mb_strlen($c['name'])])->take(25)->map(fn ($c) => $c['name'])->all();
    }

    private function pair(int $category, int $sub): array
    {
        return [Categories::findOrFail($category), $sub ? SubCategories::where('category_id', $category)->findOrFail($sub) : null];
    }

    private function retry(Marketplaces $marketplace): void
    {
        MarketplaceListings::where('marketplace_id', $marketplace->id)->where('state', 'error')->update(['state' => 'new']);
        $this->later($marketplace);
    }

    private function later(Marketplaces $marketplace): void
    {
        if ($marketplace->active) {
            defer(fn () => $this->sync->run($marketplace, 30), "pazaryeri-$marketplace->id")->always();
        }
    }

    private function find(string $driver, bool $saved = false): Marketplaces
    {
        abort_unless(isset(Marketplaces::drivers()[$driver]), 404);
        $marketplace = Marketplaces::firstOrNew(['driver' => $driver]);

        if ($saved && ! $marketplace->connected) {
            throw new HttpResponseException(redirect()->route('admin.marketplaces.connection', $driver)->with('error_message', 'Önce '.$marketplace->name.' bağlantı bilgilerini girin.'));
        }
        if ($saved && ! $marketplace->exists) {
            $marketplace->save();
        }

        return $marketplace;
    }
}
