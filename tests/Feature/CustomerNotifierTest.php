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
}
