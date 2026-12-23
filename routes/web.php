<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DemoPaymentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\ProductsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\User\FavoritesController;
use App\Http\Controllers\User\ReviewController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// Son parametre sayaçları ayırır; aksi halde sepete ekleme sayısı üye girişinin sınırından düşer.
Route::get('/kurulum', [InstallController::class, 'form'])->name('install');
Route::post('/kurulum', [InstallController::class, 'run'])->middleware('throttle:20,1,kurulum');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots']);

/* MAĞAZA */

Route::middleware('track')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('index');
    Route::redirect('/index', '/');

    Route::get('/products', [ProductsController::class, 'index'])->name('products');
    Route::get('/products/{product_id}', [ProductsController::class, 'product'])->whereNumber('product_id')->name('product');

    Route::get('/kategoriler', [CategoryController::class, 'index'])->name('categories');
    Route::get('/kategori/{slug}', [CategoryController::class, 'category'])->name('category');

    Route::get('/cart', [CartController::class, 'cart'])->name('cart');

    Route::get('/vizyon', [PagesController::class, 'page'])->defaults('slug', 'vision')->name('vision');
    Route::get('/misyon', [PagesController::class, 'page'])->defaults('slug', 'mission')->name('mission');
    Route::get('/sss', [PagesController::class, 'page'])->defaults('slug', 'sss')->name('sss');
    Route::get('/seo/{slug}', [PagesController::class, 'page'])->name('seo');
    Route::get('/iletisim', [PagesController::class, 'contact'])->name('contact');
    Route::get('/partner', [PagesController::class, 'partner'])->name('partner');

    Route::get('/blogs', [BlogController::class, 'index'])->name('blogs');
    Route::get('/blog/{slug}', [BlogController::class, 'blog'])->name('blog');
});

Route::middleware('throttle:60,1,sepet')->group(function () {
    Route::post('/add-to-cart', [CartController::class, 'addToCart'])->name('addToCart');
    Route::post('/remove-from-cart', [CartController::class, 'removeFromCart'])->name('removeFromCart');
    Route::post('/change-cart', [CartController::class, 'changeProductQuantity'])->name('changeProductQuantity');
    Route::get('/arama', [ProductsController::class, 'search'])->name('search');
});

Route::middleware('throttle:5,1,mesaj')->group(function () {
    Route::post('/iletisim', [PagesController::class, 'sendMessage'])->defaults('type', 'contact')->name('contact.send');
    Route::post('/partner', [PagesController::class, 'sendMessage'])->defaults('type', 'partner')->name('partner-application');
});

// Ödeme
Route::get('/booking', [BookingController::class, 'form'])->name('booking');
Route::post('/booking', [BookingController::class, 'store'])->middleware('throttle:15,1,odeme')->name('booking.store');

// iyzico anahtarı yokken örnek kart ve 3D ekranı (bkz. IyzicoSimulator::allowed)
Route::middleware('throttle:60,1,deneme-odeme')->group(function () {
    Route::get('/odeme/deneme/{token}', [DemoPaymentController::class, 'card'])->name('payment.demo');
    Route::post('/odeme/deneme/{token}', [DemoPaymentController::class, 'secure'])->name('payment.demo.secure');
    Route::post('/odeme/deneme/{token}/sonuc', [DemoPaymentController::class, 'finish'])->name('payment.demo.finish');
});

// Siparişe üyeliksiz erişim: bağlantıdaki anahtar siparişe özeldir.
Route::get('/siparis/{request_id}/{token}', [OrderController::class, 'show'])->name('order.public');
Route::post('/siparis/{request_id}/{token}/iptal', [OrderController::class, 'cancel'])->middleware('throttle:10,1,siparis-iptal')->name('order.cancel');
Route::post('/siparis/{request_id}/{token}/kargo', [OrderController::class, 'cargo'])->middleware('throttle:20,1,siparis-kargo')->name('order.cargo');
Route::get('/siparis/{request_id}/{token}/iade', [OrderController::class, 'returnForm'])->name('order.return');
Route::post('/siparis/{request_id}/{token}/iade', [OrderController::class, 'returnStore'])->middleware('throttle:10,1,iade')->name('order.return.store');
Route::get('/siparis/{request_id}/{token}/fatura.pdf', [OrderController::class, 'invoice'])->name('order.invoice');
Route::get('/siparis-takip', [OrderController::class, 'trackForm'])->name('order.track');
Route::post('/siparis-takip', [OrderController::class, 'track'])->middleware('throttle:10,1,siparis-takip')->name('order.track.find');

/* ÜYELİK */

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,uye-giris');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1,uye-kayit');
    Route::get('/sifremi-unuttum', [PasswordController::class, 'requestForm'])->name('password.request');
    Route::post('/sifremi-unuttum', [PasswordController::class, 'send'])->middleware('throttle:5,1,sifre-iste')->name('password.email');
    Route::get('/sifre-yenile/{token}', [PasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('/sifre-yenile', [PasswordController::class, 'reset'])->middleware('throttle:10,1,sifre-yenile')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'signOut'])->name('logout');

    Route::get('/siparislerim', [OrderController::class, 'index'])->name('orders');
    Route::get('/siparislerim/{request_id}', [OrderController::class, 'order'])->name('order');

    Route::get('/ayarlarim', [UserManagementController::class, 'preferences'])->name('preferences');
    Route::post('/ayarlarim', [UserManagementController::class, 'updateProfile'])->name('preferences.update');
    Route::post('/ayarlarim/sifre', [UserManagementController::class, 'changePassword'])->middleware('throttle:10,1,sifre-degistir')->name('preferences.password');

    Route::get('/adres-bilgilerim', [UserManagementController::class, 'addresses'])->name('addresses');
    Route::post('/adres-bilgilerim/adres-ekle', [UserManagementController::class, 'addAddress'])->name('addAddress');
    Route::post('/adres-bilgilerim/adres-sil/{address_id}', [UserManagementController::class, 'deleteAddress'])->name('deleteAddress');

    Route::get('/degerlendirmelerim', [ReviewController::class, 'index'])->name('reviews');
    Route::get('/degerlendirmelerim/ekle/{product_id}', [ReviewController::class, 'create'])->name('addReviewGet');
    Route::post('/degerlendirmelerim/ekle/{product_id}', [ReviewController::class, 'store'])->name('addReviewPost');
    Route::get('/degerlendirmelerim/duzenle/{id}', [ReviewController::class, 'edit'])->name('editReviewGet');
    Route::post('/degerlendirmelerim/duzenle/{id}', [ReviewController::class, 'update'])->name('editReviewPost');
    Route::post('/degerlendirmelerim/kaldir/{id}', [ReviewController::class, 'destroy'])->name('deleteReview');

    Route::get('/favorilerim', [FavoritesController::class, 'index'])->name('favorites');
    Route::post('/favorilerim/favori-ekle', [FavoritesController::class, 'addFavorite'])->name('addFavorite');
    Route::post('/favorilerim/favori-kaldir', [FavoritesController::class, 'removeFavorite'])->name('removeFavorite');
});

/* PANEL */

Route::get('/panel/login', [Admin\AuthController::class, 'form'])->name('admin.login');
Route::post('/panel/login', [Admin\AuthController::class, 'login'])->middleware('throttle:10,1,panel-giris');

Route::prefix('panel')->name('admin.')->middleware('checkAdmin')->group(function () {
    Route::post('/logout', [Admin\AuthController::class, 'signOut'])->name('logout');

    Route::get('/', [Admin\DashboardController::class, 'index'])->name('index');
    Route::get('/analitik', [Admin\DashboardController::class, 'analytics'])->name('analytics');

    Route::get('/products', [Admin\ProductController::class, 'index'])->name('products');
    Route::get('/products/excel', [Admin\ProductSheetController::class, 'index'])->name('products.sheet');
    Route::post('/products/excel', [Admin\ProductSheetController::class, 'upload'])->name('products.sheet.upload');
    Route::get('/products/excel/indir/{type}', [Admin\ProductSheetController::class, 'download'])->name('products.sheet.download');
    Route::get('/products/excel/{token}', [Admin\ProductSheetController::class, 'preview'])->name('products.sheet.preview');
    Route::post('/products/excel/{token}', [Admin\ProductSheetController::class, 'apply'])->name('products.sheet.apply');
    Route::get('/add-product', [Admin\ProductController::class, 'create'])->name('products.addProduct');
    Route::post('/add-product', [Admin\ProductController::class, 'store'])->name('products.store');
    Route::get('/update-product/{id}', [Admin\ProductController::class, 'edit'])->name('products.edit');
    Route::post('/update-product/{id}', [Admin\ProductController::class, 'update'])->name('products.update');
    Route::post('/delete-product/{id}', [Admin\ProductController::class, 'destroy'])->name('products.delete');
    Route::post('/update-product/{id}/variants', [Admin\ProductController::class, 'saveVariant'])->name('products.variant');
    Route::post('/product-image/{id}/delete', [Admin\ProductController::class, 'deleteImage'])->name('products.image.delete');
    Route::post('/update-product/{id}/relatives', [Admin\ProductController::class, 'saveRelatives'])->name('products.relatives');

    Route::get('/categories', [Admin\CategoriesController::class, 'mainCategories'])->name('mainCategories');
    Route::get('/sub-categories', [Admin\CategoriesController::class, 'subCategories'])->name('subCategories');
    Route::post('/categories', [Admin\CategoriesController::class, 'saveMain'])->name('mainCategories.save');
    Route::post('/sub-categories', [Admin\CategoriesController::class, 'saveSub'])->name('subCategories.save');
    Route::post('/categories/{id}/delete', [Admin\CategoriesController::class, 'deleteMain'])->name('mainCategories.delete');
    Route::post('/sub-categories/{id}/delete', [Admin\CategoriesController::class, 'deleteSub'])->name('subCategories.delete');

    Route::get('/reports/sales', [Admin\ReportsController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/sales.csv', [Admin\ReportsController::class, 'export'])->name('reports.export');
    Route::get('/reports/sale/{request_id}', [Admin\ReportsController::class, 'sale'])->name('reports.sale');
    Route::post('/reports/sale/{request_id}', [Admin\ReportsController::class, 'operate'])->name('reports.sale.operate');
    Route::post('/reports/sale/{request_id}/fatura', [Admin\InvoiceController::class, 'operate'])->middleware('throttle:60,1,fatura')->name('invoices.operate');
    Route::get('/faturalar', [Admin\InvoiceController::class, 'index'])->name('invoices');
    Route::post('/faturalar', [Admin\InvoiceController::class, 'bulk'])->middleware('throttle:20,1,fatura-toplu')->name('invoices.bulk');
    Route::get('/faturalar/{id}/belge', [Admin\InvoiceController::class, 'document'])->name('invoices.document');
    Route::post('/refunds/{id}', [Admin\ReportsController::class, 'refund'])->name('refunds.operate');

    Route::get('/returns', [Admin\ReturnsController::class, 'index'])->name('returns');
    Route::post('/returns/{id}', [Admin\ReturnsController::class, 'operate'])->name('returns.operate');

    Route::get('/pazaryerleri', [Admin\MarketplaceController::class, 'index'])->name('marketplaces');
    Route::get('/pazaryerleri/{driver}', [Admin\MarketplaceController::class, 'connection'])->name('marketplaces.connection');
    Route::post('/pazaryerleri/{driver}', [Admin\MarketplaceController::class, 'save'])->name('marketplaces.save');
    Route::post('/pazaryerleri/{driver}/islem/{action}', [Admin\MarketplaceController::class, 'action'])->middleware('throttle:20,1,pazaryeri')->name('marketplaces.action');
    Route::get('/pazaryerleri/{driver}/urunler', [Admin\MarketplaceController::class, 'products'])->name('marketplaces.products');
    Route::post('/pazaryerleri/{driver}/urunler', [Admin\MarketplaceController::class, 'toggle'])->name('marketplaces.products.save');
    Route::get('/pazaryerleri/{driver}/kategoriler', [Admin\MarketplaceController::class, 'categories'])->name('marketplaces.categories');
    Route::get('/pazaryerleri/{driver}/kategoriler/{category}/{sub}', [Admin\MarketplaceController::class, 'category'])->whereNumber(['category', 'sub'])->name('marketplaces.category');
    Route::post('/pazaryerleri/{driver}/kategoriler/{category}/{sub}', [Admin\MarketplaceController::class, 'saveCategory'])->whereNumber(['category', 'sub'])->name('marketplaces.category.save');

    Route::get('/carriers', [Admin\CarrierController::class, 'index'])->name('carriers');
    Route::post('/carriers', [Admin\CarrierController::class, 'save'])->name('carriers.save');
    Route::post('/carriers/{id}/test', [Admin\CarrierController::class, 'test'])->middleware('throttle:10,1,kargo-sina')->name('carriers.test');

    Route::get('/reviews', [Admin\ReviewController::class, 'index'])->name('reviews');
    Route::post('/reviews/{id}', [Admin\ReviewController::class, 'operate'])->name('reviews.operate');
    Route::get('/messages', [Admin\MessageController::class, 'index'])->name('messages');
    Route::post('/messages/{id}/delete', [Admin\MessageController::class, 'destroy'])->name('messages.delete');

    Route::get('/banners', [Admin\BannerController::class, 'index'])->name('banners');
    Route::post('/banners', [Admin\BannerController::class, 'save'])->name('banners.save');
    Route::post('/banners/{id}/delete', [Admin\BannerController::class, 'destroy'])->name('banners.delete');

    Route::get('/blogs', [Admin\BlogController::class, 'index'])->name('blogs');
    Route::get('/blogs/add-blog', [Admin\BlogController::class, 'form'])->name('blogs.add');
    Route::get('/blogs/update-blog/{id}', [Admin\BlogController::class, 'form'])->name('blogs.edit');
    Route::post('/blogs/save', [Admin\BlogController::class, 'save'])->name('blogs.save');
    Route::post('/blogs/{id}/delete', [Admin\BlogController::class, 'destroy'])->name('blogs.delete');

    Route::get('/seo/texts', [Admin\SeoController::class, 'index'])->name('seo.texts');
    Route::get('/seo/add', [Admin\SeoController::class, 'form'])->name('seo.add');
    Route::get('/seo/update/{id}', [Admin\SeoController::class, 'form'])->name('seo.edit');
    Route::post('/seo/save', [Admin\SeoController::class, 'save'])->name('seo.save');
    Route::post('/seo/{id}/delete', [Admin\SeoController::class, 'destroy'])->name('seo.delete');

    Route::get('/users', [Admin\UserController::class, 'users'])->name('users');
    Route::get('/panel-users', [Admin\UserController::class, 'panelUsers'])->name('panelUsers');
    Route::post('/panel-users/add', [Admin\UserController::class, 'addPanelUser'])->name('panelUsers.add');
    Route::post('/panel-users/password', [Admin\UserController::class, 'changePassword'])->name('panelUsers.password');
    Route::post('/panel-users/{id}/delete', [Admin\UserController::class, 'deletePanelUser'])->name('panelUsers.delete');

    Route::post('/upload', [Admin\SettingsController::class, 'upload'])->name('upload');
    Route::post('/settings/test/{service}', [Admin\SettingsController::class, 'test'])->middleware('throttle:10,1,ayar-test')->name('settings.test');
    Route::get('/settings/{group}', [Admin\SettingsController::class, 'show'])->name('settings');
    Route::post('/settings/{group}', [Admin\SettingsController::class, 'save'])->name('settings.save');
});
