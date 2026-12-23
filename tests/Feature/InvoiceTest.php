<?php

namespace Tests\Feature;

use App\Mail\StoreMail;
use App\Models\Bookings;
use App\Models\Carriers;
use App\Models\Invoices;
use App\Models\Marketplaces;
use App\Services\Invoices\InvoiceService;
use App\Services\Marketplaces\RemoteOrder;
use App\Services\OrderService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    private const PDF = "%PDF-1.4\nfatura";

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('local');
        Mail::fake();
        Http::preventStrayRequests();
        $this->set(['bank_accounts' => 'Banka - Mağaza - TR00']);
        config(['app.url' => 'http://localhost', 'mail.default' => 'array']);
    }

    private function demo(array $settings = []): void
    {
        $this->set($settings + ['invoice_driver' => 'deneme', 'invoice_vat' => '10', 'cargo_price' => '60', 'cargo_free_limit' => '0']);
    }

    private function nilvera(array $settings = []): void
    {
        $this->demo($settings + ['invoice_driver' => 'nilvera', 'nilvera_api_key' => 'anahtar', 'nilvera_mode' => 'test']);
    }

    /** @param array<string,mixed> $answers yol sonu => yanıt; verilmeyenler başarılı bir hesabın yanıtlarıdır */
    private function fakeNilvera(array $answers = []): void
    {
        $answers += [
            'general/Company' => ['Name' => 'Örnek Ticaret A.Ş.', 'TaxNumber' => '1234567801', 'TaxOffice' => 'Kadıköy', 'Address' => 'Cad. 1', 'District' => 'Kadıköy', 'City' => 'İstanbul'],
            'Series' => ['Content' => [['Name' => 'AAA', 'IsDefault' => false], ['Name' => 'WEB', 'IsDefault' => true]]],
            'Send/Model' => ['UUID' => 'x', 'InvoiceNumber' => 'WEB2026000000001'],
            '/Status' => ['StatusCode' => 'succeed'],
            '/Details' => ['InvoiceNumber' => 'WEB2026000000009'],
            '/pdf' => Http::response(json_encode(base64_encode(self::PDF))),
            '/Cancel' => ['ok'],
            'Check/TaxNumber/' => Http::response([], 404),
        ];
        Http::fake(function (Request $request) use ($answers) {
            if (! str_contains($request->url(), 'nilvera')) {
                return null;
            }
            $this->assertSame('Bearer anahtar', $request->header('Authorization')[0]);
            $this->assertStringStartsWith('https://apitest.nilvera.com/', $request->url());
            foreach ($answers as $part => $answer) {
                if (str_contains($request->url(), $part)) {
                    $answer = is_callable($answer) ? $answer($request) : $answer;

                    return is_array($answer) ? Http::response($answer) : $answer;
                }
            }
            $this->fail('Beklenmeyen istek: '.$request->url());
        });
    }

    /** Havalesi onaylanmış, 2 x 99,99 TL ürünlü sipariş. */
    private function paidOrder(array $overrides = [], array $product = []): Bookings
    {
        $this->checkout([$this->product(99.99, 10, $product)->id => 2], $overrides)->assertRedirect();
        $this->operate($this->lastOrder(), 'paid');

        return $this->lastOrder();
    }

    private function carrier(): Carriers
    {
        return Carriers::firstOrCreate(['name' => 'Yurtiçi Kargo']);
    }

    private function invoice(Bookings $booking, string $operation = 'issue', array $data = [])
    {
        return $this->actingAs($this->admin(), 'admin')->post(route('admin.invoices.operate', $booking->request_id), ['operation' => $operation] + $data);
    }

    public function test_demo_invoice_is_calculated_shown_to_the_customer_and_marked_invalid(): void
    {
        $this->demo();
        $booking = $this->paidOrder();

        $this->invoice($booking)->assertSessionHas('error_message', 'Siparişi taşıyacak kargo firmasını seçin.');
        $this->invoice($booking, 'preview', ['carrier_id' => $this->carrier()->id])->assertOk()->assertSee('ÖNİZLEME')->assertSee('Yurtiçi Kargo Servisi A.Ş.');
        $this->invoice($booking, 'issue', ['carrier_id' => $this->carrier()->id])->assertSessionHas('success_message');

        $invoice = Invoices::sole();
        $this->assertSame(['issued', 'earchive', 259.98], [$invoice->state, $invoice->kind, $invoice->total]);
        // 199,98 / 1,10 = 181,80 ve 60 / 1,20 = 50
        $this->assertSame([181.8, 18.18], [$invoice->data['lines'][0]['net'], $invoice->data['lines'][0]['vat']]);
        $this->assertEquals([50, 10], [$invoice->data['lines'][1]['net'], $invoice->data['lines'][1]['vat']]);
        $this->assertSame(28.18, $invoice->vat);
        $this->assertSame('11111111111', $invoice->data['buyer']['tax_no']);
        $this->assertNull($invoice->next_at);

        $this->get($booking->public_url)->assertSee('Faturayı aç');
        $this->get($invoice->public_url)->assertOk()->assertSee('ÖRNEKTİR, GEÇERSİZDİR')->assertSee($invoice->number);
        $this->get(route('order.invoice', [$booking->request_id, 'yanlis']))->assertNotFound();
        Mail::assertSent(StoreMail::class, fn ($mail) => $mail->title === 'Faturanız hazır');

        $this->invoice($booking)->assertSessionHas('error_message', 'Bu siparişin faturası zaten var.');
        $this->get(route('admin.reports.sale', $booking->request_id))->assertOk()->assertSee('Deneme, geçersiz');
        $this->get(route('admin.invoices', ['tab' => 'kesilen']))->assertOk()->assertSee($invoice->number);
    }

    public function test_demo_driver_never_works_on_a_live_site(): void
    {
        $this->demo();
        $booking = $this->paidOrder();
        config(['app.url' => 'https://magaza.com']);

        $this->assertNull(InvoiceService::driverKey());
        $this->invoice($booking)->assertSessionHas('error_message');
        $this->assertSame(0, Invoices::count());
        $this->get(route('admin.settings', 'fatura'))->assertOk()->assertDontSee('geçersiz örnek belge');
        $this->post(route('admin.settings.save', 'fatura'), ['invoice_driver' => 'deneme'])->assertSessionHasErrors('invoice_driver');
    }

    public function test_nilvera_archive_invoice_is_sent_downloaded_and_mailed(): void
    {
        $this->nilvera();
        $this->fakeNilvera();
        $booking = $this->paidOrder();
        $this->operate($booking, 'ship', ['carrier_id' => $this->carrier()->id, 'tracking_no' => '1']);
        $this->invoice($booking)->assertSessionHas('success_message', 'e-Arşiv Fatura kesildi: WEB2026000000001');

        $invoice = Invoices::sole();
        Http::assertSent(function (Request $request) use ($invoice, $booking) {
            if (! str_ends_with($request->url(), '/earchive/Send/Model')) {
                return false;
            }
            $model = $request['ArchiveInvoice'];
            $this->assertSame($invoice->uuid, $model['InvoiceInfo']['UUID']);
            $this->assertSame('WEB', $model['InvoiceInfo']['InvoiceSerieOrNumber']);
            $this->assertSame($booking->order_no, $model['InvoiceInfo']['OrderReference']['Value']);
            $this->assertSame(['EFT/HAVALE', '9860008925'], [$model['InvoiceInfo']['InternetInfo']['PaymentMethod'], $model['InvoiceInfo']['InternetInfo']['TransporterRegisterNumber']]);
            $this->assertEquals([231.8, 28.18, 259.98, 18.18, 10], array_map(fn ($k) => $model['InvoiceInfo'][$k], ['LineExtensionAmount', 'KdvTotal', 'PayableAmount', 'GeneralKDV10Total', 'GeneralKDV20Total']));
            $this->assertArrayNotHasKey('InvoiceProfile', $model['InvoiceInfo']);
            $this->assertEqualsWithDelta(181.8, $model['InvoiceLines'][0]['Price'] * 2, 0.0001);

            return true;
        });
        // Nihai tüketici için mükellef sorgusu yapılmaz.
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'Check/TaxNumber'));

        $this->assertSame(self::PDF, Storage::disk('local')->get($invoice->file));
        $this->get($invoice->public_url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        Mail::assertSent(StoreMail::class, function (StoreMail $mail) use ($invoice) {
            $mail->build();

            return $mail->title === 'Faturanız hazır' && $mail->hasAttachmentFromStorageDisk('local', $invoice->file, 'Fatura-WEB2026000000001.pdf', ['mime' => 'application/pdf']);
        });
    }

    public function test_company_registered_for_e_invoice_gets_e_invoice(): void
    {
        $this->nilvera();
        $this->fakeNilvera([
            'Check/TaxNumber/1234567890' => [['Name' => 'urn:mail:diger@a.com'], ['Name' => 'urn:mail:defaultpk@a.com']],
            '/Status' => ['InvoiceStatus' => ['Code' => 'succeed']],
        ]);
        $booking = $this->paidOrder(['is_company' => 'firm', 'billing' => ['firm_name' => 'Alıcı Ltd.', 'tax_authority' => 'Beşiktaş', 'tax_no' => '1234567890']]);
        $this->invoice($booking)->assertSessionHas('success_message');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/einvoice/Send/Model') && $r['CustomerAlias'] === 'urn:mail:defaultpk@a.com' && $r['EInvoice']['InvoiceInfo']['InvoiceProfile'] === 'TEMELFATURA' && ! isset($r['EInvoice']['InvoiceInfo']['SalesPlatform']));
        $invoice = Invoices::sole();
        $this->assertSame('einvoice', $invoice->kind);
        $this->assertFalse($invoice->cancellable);
    }

    public function test_lost_answer_does_not_create_a_second_invoice(): void
    {
        $this->nilvera();
        $sent = 0;
        $this->fakeNilvera(['Send/Model' => function () use (&$sent) {
            $sent++;
            throw new ConnectionException;
        }]);
        $booking = $this->paidOrder();
        $carrier = ['carrier_id' => $this->carrier()->id];

        $this->invoice($booking, 'issue', $carrier)->assertSessionHas('error_message', 'Nilvera\'ya ulaşılamadı.');
        $uuid = Invoices::sole()->uuid;
        $this->get(route('admin.invoices', ['tab' => 'sorunlu']))->assertSee($booking->order_no);
        // Elle yükleme de önce entegratöre bakar.
        $this->invoice($booking, 'upload', ['file' => UploadedFile::fake()->createWithContent('f.pdf', self::PDF)])->assertSessionHas('error_message');

        $this->invoice($booking, 'issue', $carrier)->assertSessionHas('success_message');
        $invoice = Invoices::sole();
        $this->assertSame([1, $uuid, 'issued', 'WEB2026000000009'], [$sent, $invoice->uuid, $invoice->state, $invoice->number]);
    }

    public function test_rejected_invoice_can_be_corrected_and_sent_again(): void
    {
        $this->nilvera();
        $sent = 0;
        // İlk gönderim reddedilir ve entegratörde kaydı oluşmaz.
        $this->fakeNilvera([
            'Send/Model' => function () use (&$sent) {
                return $sent++ ? ['InvoiceNumber' => 'WEB1'] : Http::response(['Errors' => [['Code' => '1000', 'Description' => 'Vergi numarası hatalı']]], 400);
            },
            '/Status' => function () use (&$sent) {
                return $sent < 2 ? Http::response([], 404) : ['StatusCode' => 'succeed'];
            },
        ]);
        $booking = $this->paidOrder(['is_company' => 'firm', 'billing' => ['firm_name' => 'Alıcı', 'tax_authority' => 'X', 'tax_no' => '1111111111']]);
        $carrier = ['carrier_id' => $this->carrier()->id];
        $this->invoice($booking, 'issue', $carrier)->assertSessionHas('error_message', 'Nilvera isteği reddetti: Vergi numarası hatalı');

        $this->invoice($booking, 'billing', ['type' => 'company', 'firm_name' => 'Doğru A.Ş.', 'tax_authority' => 'Y', 'tax_no' => '2222222222', 'address' => 'A', 'district' => 'B', 'city' => 'C'])->assertSessionHas('success_message');
        $this->invoice($booking, 'issue', $carrier)->assertSessionHas('success_message');
        $this->assertSame('Doğru A.Ş.', Invoices::sole()->data['buyer']['name']);
        $this->invoice($booking, 'billing', ['type' => 'individual'])->assertSessionHas('error_message');
    }

    public function test_waiting_invoice_is_completed_later_and_error_status_is_reported(): void
    {
        $this->nilvera();
        $code = 'waiting';
        $this->fakeNilvera(['Send/Model' => function () use (&$code) {
            $code = 'waiting';

            return ['InvoiceNumber' => 'WEB1'];
        }, '/Status' => function () use (&$code) {
            return ['StatusCode' => $code, 'StatusDetail' => 'Şema hatası'];
        }]);
        $booking = $this->paidOrder();
        $this->invoice($booking, 'issue', ['carrier_id' => $this->carrier()->id])->assertSessionHas('success_message', 'Fatura gönderildi, sonucu birazdan burada görünür');
        $this->get($booking->public_url)->assertDontSee('Faturayı aç');

        $code = 'error';
        $this->travel(2)->minutes();
        app(InvoiceService::class)->refreshDue();
        $invoice = Invoices::sole();
        $this->assertSame(['failed', 'Entegratör faturayı işleyemedi: Şema hatası.'], [$invoice->state, $invoice->error]);

        // Hatalı fatura yeni ETTN ile yeniden gönderilir.
        $this->invoice($booking, 'issue', ['carrier_id' => $this->carrier()->id]);
        $this->assertNotSame($invoice->uuid, Invoices::sole()->uuid);
        $code = 'succeed';
        $this->travel(2)->minutes();
        app(InvoiceService::class)->refreshDue();
        $this->assertSame('issued', Invoices::sole()->state);
    }

    public function test_invoice_is_issued_when_shipped_and_cancelled_with_the_order(): void
    {
        $this->demo(['invoice_auto' => 'ship']);
        $shipped = $this->paidOrder();
        $this->operate($shipped, 'ship', ['carrier_id' => $this->carrier()->id, 'tracking_no' => '5']);
        $this->operate($shipped, 'ship', ['carrier_id' => $this->carrier()->id, 'tracking_no' => '6']);
        $this->assertSame('issued', $shipped->invoices()->sole()->state);
        $this->invoice($shipped, 'cancel')->assertSessionHas('error_message');

        $early = $this->paidOrder();
        $this->invoice($early, 'issue', ['carrier_id' => 'none'])->assertSessionHas('success_message');
        $this->operate($early, 'cancel');
        $this->assertSame('cancelled', $early->invoices()->sole()->state);
        $this->get(route('order.invoice', [$early->request_id, $early->public_token]))->assertNotFound();
    }

    public function test_company_invoice_of_a_cancelled_order_waits_for_the_store(): void
    {
        $this->demo();
        $booking = $this->paidOrder(['is_company' => 'firm', 'billing' => ['firm_name' => 'Şahıs', 'tax_authority' => 'X', 'tax_no' => '12345678901']]);
        $this->invoice($booking, 'issue', ['carrier_id' => 'none']);
        $this->operate($booking, 'cancel');

        $this->assertSame('issued', Invoices::sole()->state);
        $this->get(route('admin.invoices', ['tab' => 'sorunlu']))->assertSee('önce onayını alın');
        $this->invoice($booking, 'cancel')->assertSessionHas('success_message');
        $this->assertSame(0, Invoices::problems()->count());
    }

    public function test_vat_rate_must_be_known_and_exempt_products_are_refused(): void
    {
        $this->demo(['invoice_vat' => 'none']);
        $this->invoice($this->paidOrder(), 'issue', ['carrier_id' => 'none']);
        $this->assertStringContainsString('KDV oranı yazılmamış', session('error_message'));
        $this->invoice($this->paidOrder([], ['vat_rate' => 0]), 'issue', ['carrier_id' => 'none']);
        $this->assertStringContainsString('istisna', session('error_message'));
        $this->invoice($this->paidOrder([], ['vat_rate' => 1]), 'issue', ['carrier_id' => 'none'])->assertSessionHas('success_message');
    }

    public function test_store_without_integrator_uploads_its_own_pdf(): void
    {
        $booking = $this->paidOrder();
        $this->get(route('admin.reports.sale', $booking->request_id))->assertOk()->assertSee('entegratör bilgilerini girin');
        file_put_contents($text = tempnam(sys_get_temp_dir(), 'fatura'), 'metin');
        $this->invoice($booking, 'upload', ['file' => new UploadedFile($text, 'f.pdf', null, null, true)])->assertSessionHasErrors('file');
        $this->invoice($booking, 'upload', ['file' => UploadedFile::fake()->createWithContent('f.pdf', self::PDF), 'number' => 'GIB2026000000001'])->assertSessionHas('success_message');

        $invoice = Invoices::sole();
        $this->assertStringContainsString('fatura', $this->get($invoice->public_url)->assertOk()->streamedContent());
        $this->invoice($booking, 'remove')->assertSessionHas('success_message');
        Storage::disk('local')->assertMissing($invoice->file);

        $this->get(route('admin.invoices'))->assertSee($booking->order_no);
        $this->post(route('admin.invoices.bulk'), ['orders' => [$booking->id], 'operation' => 'external'])->assertSessionHas('success_message');
        $this->get(route('admin.invoices'))->assertDontSee($booking->order_no);
    }

    private function marketOrder(string $driver, array $credentials, string $carrier): Bookings
    {
        $marketplace = Marketplaces::create(['driver' => $driver, 'active' => true, 'orders_from' => now()->subDay(), 'credentials' => $credentials]);
        $product = $this->product(100, 5, ['barcode' => '869', 'vat_rate' => 10]);
        $address = ['name' => 'Ali', 'surname' => 'Kaya', 'phone' => '1', 'city' => 'İzmir', 'district' => 'Konak', 'address' => 'Sok. 1', 'zip_no' => ''];

        return app(OrderService::class)->importMarketplaceOrder($marketplace, new RemoteOrder('555', '9001', Bookings::RECEIVED, now(), $address + ['email' => 'gizli@pazar.com'],
            $address + ['firm_name' => '', 'tax_authority' => '', 'tax_no' => ''], [['id' => '1', 'barcode' => $product->barcode, 'sku' => '', 'name' => 'Tişört', 'variant' => '', 'quantity' => 1, 'price' => 100]], $carrier));
    }

    public function test_trendyol_order_invoice_is_uploaded_to_trendyol(): void
    {
        $this->nilvera(['invoice_auto' => 'ship']);
        $booking = $this->marketOrder('trendyol', ['seller_id' => '77', 'api_key' => 'k', 'api_secret' => 's'], 'Trendyol Express Marketplace');
        $fails = true;
        Http::fake(['apigw.trendyol.com/*/seller-invoice-file' => function () use (&$fails) {
            return $fails ? Http::response(['message' => 'Geçici hata'], 500) : Http::response([], 201);
        }, 'apigw.trendyol.com/*' => Http::response([])]);
        $this->fakeNilvera();
        $this->operate($booking, 'prepare')->assertSessionHas('success_message');

        $invoice = Invoices::sole();
        $this->assertSame(['ODEMEARACISI' => 'marketplace', 'Trendyol', 'https://www.trendyol.com', '8590921777'], ['ODEMEARACISI' => $invoice->data['internet']['method'], $invoice->data['internet']['agent'], $invoice->data['internet']['site'], $invoice->data['transporter']['tax_no']]);
        $this->assertStringContainsString('Geçici hata', $invoice->market_error);
        $this->assertTrue(Invoices::problems()->exists());

        $fails = false;
        $this->travel(2)->minutes();
        app(InvoiceService::class)->refreshDue();
        $this->assertNotNull($invoice->refresh()->market_at);
        $this->assertFalse(Invoices::problems()->exists());
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/sellers/77/seller-invoice-file') && $r->isMultipart() && str_contains($r->body(), self::PDF) && str_contains($r->body(), 'WEB2026000000001'));
        Mail::assertNotSent(StoreMail::class, fn ($mail) => $mail->hasTo('gizli@pazar.com'));
    }

    public function test_demo_invoice_is_never_sent_to_a_real_marketplace(): void
    {
        $this->demo();
        Http::fake();
        $booking = $this->marketOrder('trendyol', ['seller_id' => '77', 'api_key' => 'k', 'api_secret' => 's'], 'Aras Kargo Marketplace');
        $this->invoice($booking)->assertSessionHas('success_message');
        $this->assertStringContainsString('gönderilmez', Invoices::sole()->market_error);
        Http::assertNothingSent();
    }

    public function test_n11_receives_the_public_link(): void
    {
        $booking = $this->marketOrder('n11', ['app_key' => 'a&b', 'app_secret' => 's'], 'MNG Kargo');
        $file = ['file' => UploadedFile::fake()->createWithContent('f.pdf', self::PDF)];
        $this->invoice($booking, 'upload', $file);
        $this->assertStringContainsString('https', Invoices::sole()->market_error);

        url()->forceScheme('https');
        $answer = '<ns:r xmlns:ns="x"><result><status>failure</status><errorMessage>Sipariş yok</errorMessage></result></ns:r>';
        Http::fake(['api.n11.com/ws/*' => function () use (&$answer) {
            return Http::response($answer);
        }]);
        $this->travel(2)->minutes();
        app(InvoiceService::class)->refreshDue();
        $this->assertStringContainsString('Sipariş yok', Invoices::sole()->market_error);

        $answer = str_replace('failure', 'success', $answer);
        $this->travel(10)->minutes();
        app(InvoiceService::class)->refreshDue();
        $this->assertNotNull(Invoices::sole()->market_at);
        Http::assertSent(fn (Request $r) => str_contains($r->body(), '<appKey>a&amp;b</appKey>') && str_contains($r->body(), 'fatura.pdf</url><orderNumber>9001<'));
    }
}
