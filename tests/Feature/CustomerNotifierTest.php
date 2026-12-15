<?php

namespace Tests\Feature;

use App\Mail\CustomerNotice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Tests\Support\HotelRoomTypeFixture;
use Tests\TestCase;

class CustomerNotifierTest extends TestCase
{
    private $db;

    protected function setUp(): void
    {
        parent::setUp();$this->db=HotelRoomTypeFixture::initialize();HotelRoomTypeFixture::migrate();
        (require base_path('database/migrations/2026_12_13_000006_create_customer_settings.php'))->up();
        (require base_path('database/migrations/2026_12_13_000009_create_notification_log.php'))->up();
        foreach(['2026_12_11_000001_create_promotion_tables','2026_12_11_000004_add_hotel_to_promotion_table'] as $m)(require base_path('database/migrations/'.$m.'.php'))->up();
        $this->db->table('customer')->insert(['id'=>3,'name'=>'Other','email'=>'other@example.test','role'=>'user']);
        config(['customer-notifications.mail_enabled'=>true,'app.url'=>'http://localhost']);
        Mail::fake();
    }

    private function prefs(int $id,array $n): void
    {
        $this->db->table('customer_setting')->updateOrInsert(['customer_id'=>$id],['preferences'=>json_encode(['notifications'=>$n])]);
    }

    private function promo(string $code): int
    {
        return $this->db->table('promotion')->insertGetId(['code'=>$code,'name'=>'Ưu đãi '.$code,'discount_type'=>'percent','discount_value'=>10,'active'=>1,'ends_on'=>'2027-12-31']);
    }

    public function test_offers_only_go_to_opted_in_customers_and_only_once(): void
    {
        $this->promo('ABC10');
        $this->prefs(2,['offers'=>true]);
        $n=app(\App\Services\CustomerNotifier::class);
        $this->assertSame(1,$n->sendOffers(CarbonImmutable::parse('2026-12-14')));
        Mail::assertSent(CustomerNotice::class,1);
        Mail::assertSent(CustomerNotice::class,fn($m)=>$m->hasTo($this->db->table('customer')->where('id',2)->value('email')));
        $this->assertSame(0,$n->sendOffers(CarbonImmutable::parse('2026-12-14')));
        $this->promo('NEW20');
        $this->assertSame(1,$n->sendOffers(CarbonImmutable::parse('2026-12-14')));
    }

    public function test_news_respects_opt_in_and_disabled_switch(): void
    {
        $this->prefs(3,['product_news'=>true]);
        $n=app(\App\Services\CustomerNotifier::class);
        $this->assertSame(1,$n->sendNews('k1','Tin mới','Nội dung'));
        $this->assertSame(0,$n->sendNews('k1','Tin mới','Nội dung'));
        config(['customer-notifications.mail_enabled'=>false]);
        $this->assertSame(0,$n->sendNews('k2','Tin mới','Nội dung'));
        Mail::assertSent(CustomerNotice::class,1);
    }

    public function test_trip_reminders_default_on_and_can_be_turned_off(): void
    {
        $hotel=$this->db->table('hotel')->value('id');
        $this->db->table('booking')->insert(['customer_id'=>2,'hotel_id'=>$hotel,'check_in'=>'2026-12-15','check_out'=>'2026-12-17','num_guests'=>2,'total_price'=>1000000,'status'=>'confirmed']);
        $n=app(\App\Services\CustomerNotifier::class);
        $this->prefs(2,['trip_reminders'=>false]);
        $this->assertSame(0,$n->sendReminders(CarbonImmutable::parse('2026-12-14')));
        $this->db->table('customer_setting')->where('customer_id',2)->delete();
        $this->assertSame(1,$n->sendReminders(CarbonImmutable::parse('2026-12-14')));
        $this->assertSame(0,$n->sendReminders(CarbonImmutable::parse('2026-12-14')));
    }

    public function test_car_pickup_and_return_reminders_go_out_once_for_confirmed_orders(): void
    {
        (require base_path('database/migrations/2026_12_13_000007_create_car_rental_tables.php'))->up();
        $loc=$this->db->table('location')->value('id');
        $v=$this->db->table('car_vehicle')->insertGetId(['location_id'=>$loc,'name'=>'Vios','category'=>'sedan','seats'=>5,'price_per_day'=>600000,'quantity'=>1,'status'=>'active']);
        $row=fn($pick,$drop)=>['customer_id'=>2,'vehicle_id'=>$v,'journey_type'=>'self-drive','pickup_location'=>'Sân bay','dropoff_location'=>'Sân bay','pickup_at'=>$pick,'dropoff_at'=>$drop,'days'=>2,'unit_price'=>600000,'total_price'=>1200000,'status'=>'confirmed','contact_name'=>'A','contact_phone'=>'0912345678'];
        $this->db->table('car_order')->insert($row('2026-12-15 09:00:00','2026-12-17 09:00:00'));   // nhận xe vào ngày mai (hôm nay 14/12)
        $this->db->table('car_order')->insert($row('2026-12-12 09:00:00','2026-12-14 09:00:00'));   // trả xe hôm nay
        $n=app(\App\Services\CustomerNotifier::class);
        $this->assertSame(2,$n->sendReminders(CarbonImmutable::parse('2026-12-14')));
        $this->assertSame(0,$n->sendReminders(CarbonImmutable::parse('2026-12-14')));
        Mail::assertSent(CustomerNotice::class,fn($m)=>str_contains($m->mailSubject,'trả xe'));
    }
}
