<?php

namespace Tests\Feature;

use App\Models\Categories;
use App\Models\Products;
use App\Services\ProductSheet;
use App\Support\Xlsx;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductSheetTest extends TestCase
{
    private function upload(array $headers, array $rows)
    {
        $path = Xlsx::write('Test', $headers, $rows);

        return $this->actingAs($this->admin(), 'admin')->post(route('admin.products.sheet.upload'), ['file' => new UploadedFile($path, 'dosya.xlsx', null, null, true)]);
    }

    /** Dosyayı yükler, önizler ve kaydeder. */
    private function import(array $headers, array $rows): array
    {
        $url = $this->upload($headers, $rows)->assertRedirect()->headers->get('Location');
        $this->assertStringContainsString('/products/excel/', $url);
        $this->get($url)->assertOk();

        return $this->postJson($url, ['offset' => 0])->assertOk()->json();
    }

    public function test_new_products_are_created_with_variants_and_categories(): void
    {
        $result = $this->import(
            ['Ürün Kodu', 'Ürün Adı', 'Barkod', 'Kategori', 'Alt Kategori', 'Renk', 'Beden', 'Stok', 'Satış Fiyatı', 'İndirimsiz Fiyat', 'KDV', 'Durum'],
            [
                ['T-1', 'Tişört', '8690000000011', 'Giyim', 'Üst', 'Beyaz', 'S', 4, '1.299,90', '1.500', '%10', 'Açık'],
                ['T-1', 'Tişört', '8690000000028', 'Giyim', 'Üst', 'Siyah', 'M', 7, '1299.90', null, '%10', 'Açık'],
                ['T-2', 'Kapalı Ürün', null, 'giyim', null, null, null, 1, 50, null, null, 'Kapalı'],
            ],
        );

        $this->assertSame([3, []], [$result['done'], $result['errors']]);
        $main = Products::where('code', 'T-1')->whereNull('parent_id')->sole();
        $variant = $main->variants()->sole();
        $this->assertSame(['8690000000011', 'S', 4, 10], [$main->barcode, $main->age, $main->stock, (int) $main->vat_rate]);
        $this->assertSame(['8690000000028', 'M', 7, $main->price_id], [$variant->barcode, $variant->age, $variant->stock, $variant->price_id]);
        $this->assertEquals([1299.90, 1500], [$main->price->sale_price, $main->price->list_price]);
        $this->assertSame('Üst', $main->sub_category->name);
        $this->assertSame(1, Categories::where('name', 'Giyim')->count());
        $this->assertSame(0, Products::where('code', 'T-2')->sole()->status);
        $this->get('/products/'.$main->id)->assertStatus(200);
    }

    public function test_stock_file_changes_only_what_is_written(): void
    {
        $product = $this->product(100, 5, ['code' => 'A1', 'color' => 'white', 'age' => 'S', 'barcode' => '111', 'description' => 'Metin']);
        $variant = Products::create($product->only('name', 'code', 'category_id', 'price_id', 'status') + ['parent_id' => $product->id, 'color' => 'white', 'age' => 'M', 'stock' => 3]);

        $result = $this->import(['Barkod', 'Ürün Kodu', 'Renk', 'Beden', 'Stok', 'Satış Fiyatı'], [
            ['111', null, null, null, 9, null],
            [null, 'a1', 'Beyaz', 'm', 0, 120],
            [null, 'A1', null, null, 4, null],
            ['999', null, null, null, 4, null],
            [null, 'A1', 'Beyaz', 'XL', 4, null],
            [null, 'A1', 'Beyaz', 'S', -1, null],
        ]);

        $this->assertSame(2, $result['done']);
        $this->assertCount(4, $result['errors']);
        $this->assertStringContainsString('2 seçeneği var', $result['errors'][0]);
        $this->assertSame([9, 0], [$product->refresh()->stock, $variant->refresh()->stock]);
        $this->assertSame('Metin', $product->description);
        $this->assertEquals(120, $product->price->sale_price);
    }

    public function test_exported_file_can_be_uploaded_back_without_changes(): void
    {
        $product = $this->product(249.9, 5, ['code' => '007', 'color' => 'white', 'age' => '36', 'photo' => 'demo/a.jpg', 'gender' => 'female']);
        Products::create($product->only('name', 'code', 'category_id', 'price_id', 'status', 'gender') + ['parent_id' => $product->id, 'color' => 'black', 'age' => '37', 'stock' => 3]);

        foreach (['products', 'stock'] as $type) {
            $sheet = app(ProductSheet::class);
            $preview = $sheet->preview($sheet->parse($sheet->export($type)));
            $this->assertSame(['new' => 0, 'variant' => 0, 'update' => 0, 'same' => 2, 'error' => 0], $preview['counts'], json_encode($preview['rows']));
        }
        $sheet = app(ProductSheet::class);
        $this->assertSame(1, $sheet->preview($sheet->parse($sheet->export('template')))['counts']['new']);
        $this->actingAs($this->admin(), 'admin')->get(route('admin.products.sheet.download', 'stock'))->assertOk()->assertDownload();
        $this->get(route('admin.products.sheet'))->assertOk();
    }

    public function test_conflicting_rows_and_foreign_barcodes_are_refused(): void
    {
        $this->product(100, 5, ['code' => 'A1', 'barcode' => '111']);
        $result = $this->import(['Ürün Kodu', 'Ürün Adı', 'Barkod', 'Kategori', 'Beden', 'Stok', 'Satış Fiyatı'], [
            ['B1', 'Yeni', '111', 'Genel', 'S', 1, 10],
            ['B2', 'Yeni', '222', 'Genel', 'S', 1, 10],
            ['B2', 'Yeni', '333', 'Genel', 'M', 1, 12],
        ]);

        $this->assertSame(1, $result['done']);
        $this->assertStringContainsString('başka bir üründe', $result['errors'][0]);
        $this->assertStringContainsString('aynı olmalı', $result['errors'][1]);
        $this->assertSame(0, Products::where('code', 'B1')->count());
    }

    public function test_images_are_downloaded_only_from_public_addresses(): void
    {
        Http::fake();
        $this->product(100, 5, ['code' => 'A1']);
        $result = $this->import(['Ürün Kodu', 'Stok', 'Görsel 1', 'Görsel 2'], [['A1', 8, 'http://127.0.0.1/a.png', 'http://169.254.169.254/x']]);

        $this->assertCount(2, $result['errors']);
        $this->assertSame(8, Products::where('code', 'A1')->value('stock'));
        Http::assertNothingSent();
    }

    public function test_wrong_files_give_a_readable_message(): void
    {
        $this->upload(['Bilinmeyen', 'Başlık'], [['a', 'b']])->assertSessionHas('error_message');
        $file = UploadedFile::fake()->createWithContent('bozuk.xlsx', 'xlsx değil');
        $this->post(route('admin.products.sheet.upload'), ['file' => $file])->assertSessionHas('error_message');
        $this->get(route('admin.products.sheet.preview', str_repeat('a', 32)))->assertRedirect(route('admin.products.sheet'));
    }

    public function test_numbers_are_read_in_turkish_and_english(): void
    {
        foreach (['1.299,90' => 1299.9, '1299.90' => 1299.9, '1,299.90' => 1299.9, '299,9 ₺' => 299.9, '1.299.000' => 1299000.0, '1.500' => 1500.0, '124.1250' => 124.125, '0.125' => 0.125, '12' => 12.0, 'abc' => null] as $text => $number) {
            $this->assertSame($number, ProductSheet::number((string) $text), $text);
        }
    }
}
