<?php

namespace Tests\Feature;

use App\Mail\StoreMail;
use App\Models\Bookings;
use App\Models\Carriers;
use App\Services\Cargo\CargoException;
use App\Services\Cargo\CargoTracker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CargoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::preventStrayRequests();
        $this->set(['cod_enabled' => '1', 'bank_enabled' => '1', 'bank_accounts' => 'Örnek Bank', 'contact_email' => 'magaza@example.com']);
    }

    private function carrier(string $driver, ?array $credentials = null): Carriers
    {
        return Carriers::create(['name' => config("cargo.drivers.$driver.label"), 'driver' => $driver, 'status' => 1,
            'credentials' => $credentials ?? array_map(fn () => 'gizli&1', config("cargo.drivers.$driver.fields"))]);
    }

    private function shipped(Carriers $carrier, string $no = 'TR123'): Bookings
    {
        $this->checkout([$this->product()->id => 1], ['payment_method' => 'cod']);
        $booking = $this->lastOrder();
        $this->operate($booking, 'ship', ['carrier_id' => $carrier->id, 'tracking_no' => $no]);
        $booking->update(['cargo_date' => now()->subDays(3)]);

        return $booking->refresh();
    }

    private static function soap(string $body): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/"><s:Body>'.$body.'</s:Body></s:Envelope>';
    }

    private static function yurtici(string $status, string $item = ''): string
    {
        return self::soap('<n:queryShipmentResponse xmlns:n="http://yurticikargo.com.tr/ShippingOrderDispatcherServices"><ShippingDeliveryVO><outFlag>0</outFlag><outResult>Başarılı</outResult>'
            .'<shippingDeliveryDetailVO><cargoKey>YOK</cargoKey><errCode>82509</errCode><errMessage>Kayıt bulunamadı</errMessage></shippingDeliveryDetailVO>'
            ."<shippingDeliveryDetailVO><cargoKey>TR123</cargoKey><operationMessage>Kargo teslimattadır.</operationMessage><operationStatus>$status</operationStatus><shippingDeliveryItemDetailVO>"
            .'<trackingUrl>https://selfservis.yurticikargo.com/reports/SSWDocumentDetail.aspx?DocId=1</trackingUrl>'.$item
            .'<invDocCargoVOArray><unitName>BORNOVA</unitName><eventId>DG</eventId><eventName>Dağıtıma çıktı</eventName><reasonName>Sorun Yok</reasonName><eventDate>'.now()->subDay()->format('Ymd').'</eventDate><eventTime>091500</eventTime><cityName>İZMİR</cityName></invDocCargoVOArray>'
            .'<invDocCargoVOArray><unitName>TUZLA</unitName><eventId>YK</eventId><eventName>Yüklendi</eventName><eventDate>'.now()->subDays(2)->format('Ymd').'</eventDate><eventTime>203000</eventTime><cityName>İSTANBUL</cityName></invDocCargoVOArray>'
            .'</shippingDeliveryItemDetailVO></shippingDeliveryDetailVO></ShippingDeliveryVO></n:queryShipmentResponse>');
    }

    public function test_movements_reach_the_order_and_delivery_completes_it(): void
    {
        $booking = $this->shipped($this->carrier('yurtici'));
        $url = route('order.cargo', [$booking->request_id, $booking->public_token]);
        $done = '<deliveryDate>'.now()->subHours(20)->format('Ymd').'</deliveryDate><deliveryTime>'.now()->subHours(20)->format('His').'</deliveryTime>';
        Http::fake(['ws.yurticikargo.com/*' => Http::sequence()->push(self::yurtici('IND'))->push(self::yurtici('DLV', $done))]);

        $this->post(route('order.cargo', [$booking->request_id, 'yanlis']))->assertNotFound();
        $before = $booking->stamp;
        $stamp = $this->post($url)->assertOk()->json('stamp');
        $this->assertNotSame($before, $stamp);
        $this->post($url)->assertExactJson(['stamp' => $stamp]);
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r->body(), '<wsPassword>gizli&amp;1</wsPassword>') && str_contains($r->body(), '<keys>TR123</keys><keys>'.$booking->order_no.'</keys>'));

        $this->get($booking->public_url)->assertOk()->assertSeeInOrder(['Siparişiniz dağıtımda', 'SSWDocumentDetail', 'Kargo Durumu', 'Dağıtıma çıktı', 'Kargo Hareketleri', 'Dağıtıma çıktı', 'BORNOVA / İZMİR', 'Yüklendi'])->assertDontSee('Sorun Yok');
        $this->actingAs($this->admin(), 'admin')->get(route('admin.reports.sale', $booking->request_id))->assertOk()->assertSee('Şimdi Sorgula')->assertSee('Dağıtıma çıktı');
        $this->get(route('admin.reports.sales'))->assertOk()->assertSeeInOrder(['Kargoda', 'Dağıtıma çıktı', 'BORNOVA / İZMİR']);

        $this->travel(31)->minutes();
        $this->assertSame(1, app(CargoTracker::class)->refreshDue(10));
        $booking->refresh();
        $this->assertSame([Bookings::DELIVERED, 'paid'], [$booking->status, $booking->payment_status]);
        $this->assertTrue($booking->delivered_at->lt(now()->subHours(19)));
        $this->assertSame(0, app(CargoTracker::class)->refreshDue(10));
    }

    public function test_automatic_delivery_can_be_turned_off_and_problems_reach_the_store(): void
    {
        $this->set(['cargo_auto_deliver' => '0']);
        $booking = $this->shipped($this->carrier('yurtici'));
        Http::fake(['ws.yurticikargo.com/*' => Http::sequence()->push(self::yurtici('DLV', '<returnStatus>2</returnStatus>'))->push(self::yurtici('DLV'))]);
        $this->operate($booking, 'cargo')->assertSessionHas('success_message');
        $this->assertSame('returned', $booking->cargo->refresh()->state);
        Mail::assertSent(StoreMail::class, fn ($mail) => $mail->hasTo('magaza@example.com') && str_starts_with($mail->title, 'Kargo sorunu'));

        $this->travel(1)->minutes();
        $this->operate($booking, 'cargo');
        $this->assertSame([Bookings::SHIPPED, 'delivered'], [$booking->refresh()->status, $booking->cargo->state]);

        // Firma seçilmeden kargoya verilmez.
        $this->operate($booking, 'ship', ['tracking_no' => 'TR8'])->assertSessionHasErrors('carrier_id');

        // Takip numarası değişince eski gönderinin hareketleri kalmaz.
        $this->operate($booking, 'ship', ['carrier_id' => $booking->cargo->carrier_id, 'tracking_no' => 'TR9']);
        $this->assertNull($booking->cargo->refresh()->movements);
    }

    public function test_errors_are_shown_only_to_the_store(): void
    {
        $booking = $this->shipped($this->carrier('yurtici'));
        Http::fake(['*' => Http::response(self::soap('<r><ShippingDeliveryVO><outFlag>1</outFlag><outResult>Kullanıcı adı veya şifre hatalı</outResult></ShippingDeliveryVO></r>'))]);
        $this->operate($booking, 'cargo')->assertSessionHas('error_message', 'Yurtiçi Kargo: Kullanıcı adı veya şifre hatalı');
        $this->flushSession()->get($booking->public_url)->assertOk()->assertDontSee('şifre hatalı');
    }

    public static function carriers(): array
    {
        $aras = fn (array $rows) => self::soap('<GetQueryJSONResponse xmlns="http://tempuri.org/"><GetQueryJSONResult>'.htmlspecialchars(json_encode(['QueryResult' => $rows], JSON_UNESCAPED_UNICODE)).'</GetQueryJSONResult></GetQueryJSONResponse>');

        return [
            'aras' => ['aras', fn () => Http::sequence()
                ->push($aras(['Cargo' => ['KARGO TAKİP NO' => 'TR123', 'DURUMU' => 'TESLİM EDİLDİ', 'TESLİM TARİHİ' => '22.12.2026', 'TESLİM SAATİ' => '14:30']]))
                ->push($aras(['CargoTransaction' => [['İŞLEM TARİHİ' => '21.12.2026 10:00', 'ŞUBE' => 'Tuzla', 'AÇIKLAMA' => 'Yola çıktı'], ['İŞLEM TARİHİ' => '22.12.2026 14:30', 'ŞUBE' => 'Bornova', 'AÇIKLAMA' => 'Teslim edildi']]])), 'delivered', 2, '2026-12-22 14:30'],
            'surat' => ['surat', fn () => Http::sequence()
                ->push(self::soap('<KargoTakipHareketDetayiV2Response xmlns="http://tempuri.org/"/>'))
                ->push(self::soap('<KargoTakipHareketDetayliV2Response xmlns="http://tempuri.org/"><KargoTakipHareketDetayliV2Result>'.htmlspecialchars('<?xml version="1.0" encoding="utf-16"?><NewDataSet><Hareket><IslemTarihi>2026-12-21T10:00:00</IslemTarihi><Birim>Tuzla</Birim><Islem>Kargo yüklendi</Islem></Hareket><Hareket><IslemTarihi>2026-12-22T09:00:00</IslemTarihi><Birim>Bornova</Birim><Islem>Dağıtıma çıkarıldı</Islem></Hareket></NewDataSet>').'</KargoTakipHareketDetayliV2Result></KargoTakipHareketDetayliV2Response>')), 'delivery', 2, null],
            'ptt' => ['ptt', fn () => Http::response(self::soap('<ns:barkodSorguResponse xmlns:ns="http://hareket.ptt.gov.tr"><ns:return xmlns:a="http://hareket.ptt.gov.tr/xsd"><a:aliciTeslimTarih>20261222</a:aliciTeslimTarih><a:hataKodu>1</a:hataKodu><a:kabulIsyeri>KADIKÖY</a:kabulIsyeri><a:kabulTarih>20261221</a:kabulTarih><a:gonTeslimTarih>-</a:gonTeslimTarih><a:sonIslemAciklama>Teslim Edildi</a:sonIslemAciklama><a:sonIslemTarih>20261222</a:sonIslemTarih></ns:return></ns:barkodSorguResponse>')), 'delivered', 2, '2026-12-22 00:00'],
            'mng' => ['mng', fn () => Http::sequence()->push(['jwt' => 'x'])->push(['shipmentStatusCode' => 6, 'shipmentStatus' => 'TESLİM EDİLEMEDİ', 'trackingUrl' => 'javascript:alert(1)'])->push([['eventStatus' => 'TESLIM_EDILEMEDI', 'eventDateTime' => '22-12-2026 11:00:00', 'location' => 'Bornova']]), 'failed', 1, null],
            'hepsijet' => ['hepsijet', fn () => Http::sequence()->push(['status' => 'OK', 'data' => ['token' => 't']])->push(['status' => 'OK', 'data' => [['deliveryStatus' => 'DELIVERED', 'transactions' => [['transactionDateTime' => '2026-12-22T11:00:00', 'transaction' => 'Teslim edildi', 'deliveryStatus' => 'DELIVERED', 'location' => 'Bornova']]]]]), 'delivered', 1, '2026-12-22 11:00'],
        ];
    }

    #[DataProvider('carriers')]
    public function test_each_carrier_answer_is_understood(string $driver, callable $answers, string $state, int $count, ?string $delivered): void
    {
        Http::fake(['*' => $answers()]);
        $tracking = app(CargoTracker::class)->test($this->carrier($driver), 'TR123');
        $this->assertSame([$state, $count, $delivered], [$tracking->state, count($tracking->movements), $tracking->deliveredAt?->format('Y-m-d H:i')]);
    }

    public function test_panel_keeps_credentials_encrypted_and_secret(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $data = ['name' => 'Aras Kargo', 'driver' => 'aras', 'status' => '1', 'credentials' => ['username' => 'kullanici', 'password' => 'cok-gizli', 'customer_code' => '42']];
        $this->post(route('admin.carriers.save'), $data)->assertSessionHas('success_message');
        $carrier = Carriers::latest('id')->first();
        $this->assertStringNotContainsString('cok-gizli', DB::table('carriers')->value('credentials'));
        $this->get(route('admin.carriers'))->assertOk()->assertSee('kullanici')->assertDontSee('cok-gizli')->assertSee('Takip bağlı');

        $this->post(route('admin.carriers.save'), ['id' => $carrier->id, 'credentials' => ['username' => 'yeni', 'password' => '', 'customer_code' => '42']] + $data);
        $this->assertSame(['yeni', 'cok-gizli'], [$carrier->refresh()->secrets['username'], $carrier->secrets['password']]);

        $this->post(route('admin.carriers.save'), ['id' => $carrier->id, 'driver' => 'ptt', 'credentials' => []] + $data);
        $this->assertFalse($carrier->refresh()->connected);
        $this->expectException(CargoException::class);
        app(CargoTracker::class)->test($carrier, '1');
    }

    public function test_demo_carrier_works_only_locally(): void
    {
        $booking = $this->shipped($this->carrier('deneme'));
        config(['store.demo_payment' => false]);
        $this->assertFalse(app(CargoTracker::class)->refresh($booking));
        config(['store.demo_payment' => true]);
        $this->assertTrue(app(CargoTracker::class)->refresh($booking));
        $this->assertSame(Bookings::DELIVERED, $booking->refresh()->status);
    }
}
