<?php

namespace Tests\Feature;

use App\Models\Banners;
use App\Models\Blogs;
use App\Models\Categories;
use App\Models\Products;
use App\Models\SeoPages;
use App\Models\SubCategories;
use App\Models\User;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StoreTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_storefront_page_opens(): void
    {
        $product = Products::whereNull('parent_id')->first();
        foreach (['/', '/products', "/products/$product->id", '/products?q=kazak&sort=cheap&price-min=10,5', '/products?q[]=a&category[]=x&sort[]=1', '/kategoriler', '/kategori/giyim', '/cart', '/iletisim', '/partner', '/sss',
            '/vizyon', '/misyon', '/blogs', '/blog/deri-canta-bakimi', '/login', '/register', '/siparis-takip', '/sitemap.xml', '/robots.txt', '/arama?text=kaz', '/seo/gizlilik-ve-kvkk'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/kategori/yok')->assertNotFound();
        $this->get('/products/99999')->assertRedirect(route('products'));
    }

    public function test_every_panel_page_opens_and_requires_login(): void
    {
        $urls = collect(Route::getRoutes())->filter(fn ($r) => str_starts_with((string) $r->getName(), 'admin.') && in_array('GET', $r->methods()) && ! str_contains($r->uri(), '{') && $r->getName() !== 'admin.login')->map->uri()
            ->merge([
                'panel/update-product/'.Products::whereNull('parent_id')->value('id'), 'panel/blogs/update-blog/'.Blogs::value('id'), 'panel/seo/update/'.SeoPages::value('id'),
                'panel/categories?edit='.Categories::value('id'), 'panel/sub-categories?edit='.SubCategories::value('id'),
            ])
            ->merge(collect(config('store.groups'))->keys()->map(fn ($g) => "panel/settings/$g"));
        $this->assertGreaterThan(25, $urls->count());

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }
        // Mağaza üyesi panele giremez.
        $this->actingAs(User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret123']))->get('/panel')->assertRedirect(route('admin.login'));
        $this->actingAs($this->admin(), 'admin');
        foreach ($urls as $url) {
            $this->assertSame(200, $this->get($url)->getStatusCode(), $url);
        }
    }

    public function test_settings_change_the_theme_and_secrets_stay_encrypted(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->post('/panel/settings/gorunum', ['color_primary' => '#123456', 'color_secondary' => '#ffffff', 'color_accent' => '#000000', 'color_dark' => '#111111'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('--primary:#123456;--on-primary:#ffffff', false)->assertSee('--on-secondary:#1c1c1c', false);
        $this->post('/panel/settings/gorunum', ['color_primary' => 'red;}', 'color_secondary' => '#ffffff', 'color_accent' => '#000000', 'color_dark' => '#111111'])->assertSessionHasErrors('color_primary');

        $keys = ['iyzico_enabled' => '1', 'iyzico_mode' => 'live', 'iyzico_installments' => '6', 'cod_fee' => '12,50', 'iyzico_api_key' => ' key-1 ', 'iyzico_secret_key' => 'gizli-anahtar'];
        $this->post('/panel/settings/odeme', $keys)->assertSessionHasNoErrors();
        $this->assertSame(['key-1', 'gizli-anahtar', '12.50'], [setting('iyzico_api_key'), setting('iyzico_secret_key'), setting('cod_fee')]);
        $this->assertStringNotContainsString('gizli-anahtar', DB::table('settings')->pluck('value')->implode('|'));
        $this->get('/panel/settings/odeme')->assertDontSee('gizli-anahtar');

        // Boş bırakılan şifre alanı kayıtlı değeri silmez, "sil" kutusu siler.
        $this->post('/panel/settings/odeme', array_merge($keys, ['iyzico_secret_key' => '']));
        $this->assertSame('gizli-anahtar', setting('iyzico_secret_key'));
        $this->post('/panel/settings/odeme', array_merge($keys, ['iyzico_secret_key' => '', 'iyzico_secret_key_remove' => '1']));
        $this->assertEmpty(setting('iyzico_secret_key'));
    }

    public function test_product_filters_keep_each_other_and_can_be_removed(): void
    {
        $category = Categories::where('slug', 'giyim')->first();
        $page = $this->get("/products?category=$category->id&price-min=100&gender=female&sort=price-asc&price-max=")->assertOk()->assertSee('100 ₺ ve üzeri');
        $active = $page->viewData('active');
        $this->assertCount(3, $active);
        $this->assertSame(route('products', ['price-min' => '100', 'gender' => 'female', 'sort' => 'price-asc']), $active[$category->name]);
        $this->assertTrue($page->viewData('products')->every(fn ($p) => $p->category_id === $category->id && $p->gender === 'female'));
        $this->get('/products?gender=x&sort=y&price-min=abc')->assertOk()->assertDontSee('active-filters');
        $this->get('/products?gender[]=x&sort[]=y&price-min[]=1')->assertOk();
    }

    public function test_empty_store_details_are_hidden_from_customers_and_shown_to_the_admin(): void
    {
        $this->set(['company_title' => 'Örnek <Ticaret>', 'contact_phone' => '0212 000 00 00', 'company_kep' => '', 'contact_address' => '']);
        $this->get('/seo/on-bilgilendirme-formu')->assertOk()->assertSee('<dt>Unvan</dt><dd>Örnek &lt;Ticaret&gt;</dd>', false)->assertSee('<dt>Telefon</dt>', false)
            ->assertDontSee('<dt>KEP</dt>', false)->assertDontSee('admin-note', false);
        $this->get('/seo/gizlilik-ve-kvkk')->assertSee('Örnek <Ticaret> tarafından');
        $this->actingAs($this->admin(), 'admin');
        $this->get('/seo/on-bilgilendirme-formu')->assertSee('admin-note', false)->assertSee('Adres, ')->assertSee('KEP, ');
    }

    public function test_marquee_is_managed_from_the_panel(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $defaults = collect(config('store.groups.anasayfa.sections'))->collapse()->reject(fn ($f) => $f['type'] === 'bool')->map(fn ($f) => $f['default'])->all();
        $this->post('/panel/settings/anasayfa', ['home_marquee' => '1', 'marquee_text' => "Yaz indirimi\n{limit} TL üzeri kargo bedava"] + $defaults)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('class="marquee"', false)->assertSee('Yaz indirimi')->assertSee('TL üzeri kargo bedava')->assertDontSee('{limit}');
        $this->post('/panel/settings/anasayfa', $defaults)->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('class="marquee"', false);
    }

    public function test_uploads_accept_only_images(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $data = ['slug' => 'double', 'status' => '1', 'text_style' => 'light', 'title' => 'Kış <İndirimi>', 'button' => 'Hemen Al'];
        file_put_contents($php = tempnam(sys_get_temp_dir(), 'up'), '<?php echo 1;');
        $this->post('/panel/banners', $data + ['image' => new UploadedFile($php, 'a.jpg', 'image/jpeg', null, true)])->assertSessionHasErrors('image');
        $this->post('/panel/banners', $data + ['link' => 'javascript:alert(1)', 'image' => UploadedFile::fake()->image('a.png')])->assertSessionHasErrors('link');
        $this->post('/panel/banners', $data + ['image' => UploadedFile::fake()->image('b.png')])->assertSessionHasNoErrors();
        $banner = Banners::latest('id')->first();
        $path = public_path('uploads/'.$banner->photo);
        $this->assertFileExists($path);
        $this->get('/')->assertSee($banner->photo)->assertSee('Kış &lt;İndirimi&gt;', false)->assertSee('Hemen Al');
        $this->set(['home_double_banner' => '0']);
        $this->get('/')->assertDontSee($banner->photo);
        $this->post(route('admin.banners.delete', $banner->id));
        $this->assertFileDoesNotExist($path);
        @File::deleteDirectory(dirname($path), true) && @rmdir(dirname($path));

        // Demo görselleri silinmez.
        $this->post(route('admin.banners.delete', Banners::first()->id));
        $this->assertFileExists(public_path('uploads/demo/hero-1.jpg'));
    }

    public function test_page_placeholders_are_filled_and_escaped(): void
    {
        $this->set(['company_title' => 'Örnek <b>A.Ş.</b>', 'return_days' => '20']);
        $this->get('/seo/mesafeli-satis-sozlesmesi')->assertSee('Örnek &lt;b&gt;A.Ş.&lt;/b&gt;', false)->assertSee('20 gün')->assertDontSee('{unvan}');
        foreach (SeoPages::pluck('slug')->reject(fn ($s) => $s === 'contact') as $slug) {
            $this->get("/seo/$slug")->assertOk();
            $this->assertDoesNotMatchRegularExpression('/\{[a-z_]+\}/', SeoPages::where('slug', $slug)->first()->rendered_text);
        }
    }

    public function test_analytics_counts_visitors_without_bots(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone)')->get('/');
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone)')->get('/products');
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/');
        $this->assertSame([2, 1], [DB::table('analytics_events')->count(), DB::table('analytics_events')->distinct()->count('visitor')]);
    }

    public function test_password_reset(): void
    {
        $user = User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret123']);
        $token = app('auth.password.broker')->createToken($user);
        $this->post('/sifre-yenile', ['token' => $token, 'email' => $user->email, 'password' => 'yenisifre1', 'password_confirmation' => 'yenisifre1'])->assertSessionHasNoErrors();
        $this->post('/login', ['email' => $user->email, 'password' => 'yenisifre1']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_card_offers_one_photo_and_link_for_each_color(): void
    {
        $product = $this->product();
        $product->update(['photo' => 'uploads/a.jpg', 'color' => 'white']);
        foreach ([['black', 'S', 'uploads/b.jpg'], ['black', 'M', 'uploads/c.jpg'], ['red', 'S', null], ['green', 'S', 'uploads/d.jpg']] as [$color, $age, $photo]) {
            $variants[] = Products::create(['parent_id' => $product->id, 'color' => $color, 'age' => $age, 'photo' => $photo] + $product->only('name', 'category_id', 'price_id', 'stock', 'status') + ['code' => $color.$age]);
        }

        $this->assertSame([$product->id, $variants[0]->id, $variants[3]->id], $product->refresh()->color_photos->pluck('id')->all());
        $this->get('/products')->assertOk()->assertSee('data-url="'.route('product', $variants[3]->id).'"', false)->assertDontSee('uploads/c.jpg');
    }

    public function test_sample_reviews_are_added_only_on_a_local_address(): void
    {
        Products::where('photo', 'like', 'demo/%')->update(['photo' => null]);
        $product = $this->product();
        $product->update(['photo' => 'demo/a.jpg']);
        $before = User::count();
        config(['app.url' => 'https://magaza.example.com']);
        $this->artisan('store:sample-reviews')->assertFailed();
        $this->assertDatabaseCount('reviews', 0);

        config(['app.url' => 'http://localhost']);
        $this->artisan('store:sample-reviews')->assertSuccessful();
        $this->artisan('store:sample-reviews')->assertSuccessful();
        $this->assertDatabaseCount('reviews', 8);
        $this->get(route('product', $product->id))->assertOk()->assertSee('7 değerlendirme')->assertSee('review-item', false);
        $this->artisan('store:sample-reviews', ['--delete' => true])->assertSuccessful();
        $this->assertDatabaseCount('reviews', 0);
        $this->assertDatabaseCount('users', $before);
    }

    public function test_sample_brand_is_local_only_and_keeps_entered_values(): void
    {
        config(['app.url' => 'https://magaza.example']);
        $this->artisan('store:sample-brand')->assertFailed();

        config(['app.url' => 'http://ecommerce.test']);
        app(Settings::class)->set(['store_name' => 'istanbul Giyim']);
        $this->artisan('store:sample-brand')->assertSuccessful();
        $this->assertSame('istanbul Giyim', setting('store_name'));
        $this->assertSame('demo/marka/logo.png', setting('logo'));

        $this->artisan('store:sample-brand', ['--delete' => true])->assertSuccessful();
        $this->assertEmpty(setting('logo'));
        $this->get('/')->assertOk()->assertSee('<span class="logo-mark" aria-hidden="true">İ</span>istanbul Giyim', false)->assertSee('data:image/svg+xml', false);
    }
}
