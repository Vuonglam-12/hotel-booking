<?php
namespace Tests\Feature;

use App\Services\CatalogCompletionService;
use Tests\Support\HotelRoomTypeFixture;
use Tests\TestCase;

class CatalogCompletionTest extends TestCase
{
    private $db;

    protected function setUp(): void
    {
        parent::setUp();$this->db=HotelRoomTypeFixture::initialize();HotelRoomTypeFixture::migrate();
        (require base_path('database/migrations/2026_10_31_000004_allow_verified_room_catalog_without_rates.php'))->up();
        (require base_path('database/migrations/2026_11_02_000001_allow_rooms_pending_price.php'))->up();
        (require base_path('database/migrations/2026_10_12_000005_replace_booking_status_unique.php'))->up();
        $this->db->table('hotel')->where('id',1)->update(['star_rating'=>5,'description'=>null,'address'=>null,'status'=>'inactive']);
        $this->db->table('hotel')->where('id',2)->update(['star_rating'=>5,'description'=>'Mô tả cũ của chủ dự án','address'=>'12 Đường cũ','status'=>'active']);
        $this->db->table('hotel')->where('id',3)->update(['star_rating'=>3,'status'=>'closed','description'=>'  ','address'=>'']);
        // The fixture's own category in hotel 1 uses the same level as the Deluxe added below, so the anchor is unambiguous.
        $this->db->table('hotel_room_type')->where('hotel_id',1)->where('room_type_id',1)->update(['base_price'=>'6500000.00','name'=>'Deluxe Room']);
        $this->db->table('room')->where('hotel_id',1)->where('room_type_id',1)->update(['price'=>'6500000.00']);
        config(['logging.channels.stderr.level'=>'critical','app.env'=>'testing']);
    }

    /** Adds one catalogue category for a hotel with `$rooms` physical rooms. */
    private function type(int $id,int $hotel,string $name,?string $price,int $rooms=3,string $status='active',string $roomStatus=null): int
    {
        $this->db->table('room_type')->insertOrIgnore(['id'=>$id,'name'=>$name,'capacity'=>2,'base_price'=>$price,'description'=>'x','bed_type'=>'King']);
        $recordId=$this->db->table('hotel_room_type')->insertGetId(['hotel_id'=>$hotel,'room_type_id'=>$id,'name'=>$name,'base_price'=>$price,'capacity'=>2,'amenities'=>'[]','status'=>$status]);
        for($i=0;$i<$rooms;$i++)$this->db->table('room')->insert(['hotel_id'=>$hotel,'room_type_id'=>$id,'room_number'=>$id.'0'.$i,'floor'=>1,'price'=>$price,'capacity'=>2,
            'status'=>$roomStatus??($price===null?'maintenance':'available'),'catalog_retired'=>false]);
        return $recordId;
    }

    private function fixtures(): array
    {
        // Hotel 1 already sells a Deluxe at 6.500.000 → its other categories scale from it.
        $priced=$this->type(20,1,'Deluxe Room','6500000.00');
        $suite=$this->type(21,1,'Ocean View Suite',null);
        $villa=$this->type(22,1,'Two Bedroom Beach Pool Villa',null);
        // Hotel 2 prices from its own fixture category (800.000 ₫ Deluxe); hotel 3 has no categories.
        $lonely=$this->type(23,2,'Deluxe Room',null);
        return compact('priced','suite','villa','lonely');
    }

    public function test_dry_run_writes_nothing_and_reports_the_plan(): void
    {
        $ids=$this->fixtures();$before=$this->db->table('hotel_room_type')->orderBy('id')->get()->toJson().$this->db->table('room')->orderBy('id')->get()->toJson().$this->db->table('hotel')->orderBy('id')->get()->toJson();
        $this->artisan('catalog:complete')->expectsOutputToContain('CHƯA GHI GÌ')->assertSuccessful();
        $this->assertSame($before,$this->db->table('hotel_room_type')->orderBy('id')->get()->toJson().$this->db->table('room')->orderBy('id')->get()->toJson().$this->db->table('hotel')->orderBy('id')->get()->toJson());
        $this->assertSame(0,$this->db->table('hotel_room_type_evidence')->count());
        $plan=app(CatalogCompletionService::class)->plan();
        $this->assertSame(3,$plan['summary']['types_to_price']);$this->assertSame(2,$plan['summary']['hotels_to_activate']);
        $this->assertSame($ids['suite'],$plan['prices'][0]['hotel_room_type_id']);
    }

    public function test_apply_fills_prices_makes_rooms_bookable_and_keeps_existing_values(): void
    {
        $ids=$this->fixtures();
        $result=app(CatalogCompletionService::class)->apply();
        $this->assertSame(3,$result['summary']['types_to_price']);$this->assertSame(9,$result['summary']['rooms_made_bookable']);
        $price=fn($id)=>$this->db->table('hotel_room_type')->where('id',$id)->value('base_price');
        $this->assertSame('6500000.00',$price($ids['priced']),'existing price must be preserved');
        // Same hotel: suite and villa scale from the Deluxe anchor, rounded to 50.000 ₫.
        foreach([$ids['suite'],$ids['villa']] as $id){$v=(float)$price($id);$this->assertGreaterThan(6500000,$v);$this->assertSame(0.0,fmod($v,50000.0));}
        $this->assertGreaterThan((float)$price($ids['suite']),(float)$price($ids['villa']));
        $this->assertNotNull($price($ids['lonely']));$this->assertGreaterThanOrEqual(300000,(float)$price($ids['lonely']));
        // Physical rooms of priced categories are ready; the already-priced category was not touched.
        $this->assertSame(0,$this->db->table('room')->where('room_type_id',21)->where(fn($q)=>$q->whereNull('price')->orWhere('status','maintenance'))->count());
        $this->assertSame($price($ids['suite']),$this->db->table('room')->where('room_type_id',21)->value('price'));
        $this->assertSame(3,$this->db->table('room')->where('room_type_id',21)->where('status','available')->count());
        $this->assertSame($price($ids['suite']),$this->db->table('room_type')->where('id',21)->value('base_price'));
        $this->assertSame(3,$this->db->table('hotel_room_type_evidence')->where('source_key',CatalogCompletionService::EVIDENCE_KEY)->count());
        $evidence=$this->db->table('hotel_room_type_evidence')->first();
        $this->assertStringNotContainsStringIgnoringCase('demo',$evidence->issues.$evidence->verified_fields);
    }

    public function test_apply_fills_only_empty_hotel_text_and_switches_every_hotel_on(): void
    {
        $this->fixtures();app(CatalogCompletionService::class)->apply();
        $this->assertSame(0,$this->db->table('hotel')->where('status','!=','active')->count());
        $h1=$this->db->table('hotel')->where('id',1)->first();
        $this->assertStringContainsString('Hotel 1 là khách sạn 5 sao tại Test city',$h1->description);$this->assertStringContainsString('giá từ 6.500.000 ₫',$h1->description);
        $this->assertSame('Test city',$h1->address);
        $h2=$this->db->table('hotel')->where('id',2)->first();
        $this->assertSame('Mô tả cũ của chủ dự án',$h2->description);$this->assertSame('12 Đường cũ',$h2->address);
        $h3=$this->db->table('hotel')->where('id',3)->first();
        $this->assertStringContainsString('Hotel 3 là khách sạn 3 sao',$h3->description);$this->assertSame('Test city',$h3->address);
        $this->assertNull($this->db->table('hotel')->where('id',1)->value('phone'),'phone numbers are never invented');
        $this->assertStringNotContainsStringIgnoringCase('demo',$h1->description.$h3->description);
    }

    public function test_rerun_is_idempotent_and_booked_or_retired_rooms_are_left_alone(): void
    {
        $this->fixtures();
        $bookedRoom=$this->db->table('room')->where('room_type_id',21)->orderBy('id')->value('id');
        $this->db->table('customer')->insertOrIgnore(['id'=>9,'name'=>'C','email'=>'c@example.test','role'=>'user']);
        $booking=$this->db->table('booking')->insertGetId(['customer_id'=>9,'hotel_id'=>1,'check_in'=>'2031-01-01','check_out'=>'2031-01-02','num_guests'=>1,'total_price'=>'1.00','status'=>'cancelled']);
        $this->db->table('booking_room')->insert(['booking_id'=>$booking,'room_type_id'=>21,'room_id'=>$bookedRoom,'quantity'=>1,'nights'=>1,'price_at_booking'=>'1.00']);
        $retired=$this->db->table('room')->where('room_type_id',22)->orderBy('id')->value('id');
        $this->db->table('room')->where('id',$retired)->update(['catalog_retired'=>true]);
        $first=app(CatalogCompletionService::class)->apply();
        $this->assertNull($this->db->table('room')->where('id',$bookedRoom)->value('price'));
        $this->assertSame('maintenance',$this->db->table('room')->where('id',$bookedRoom)->value('status'));
        $this->assertNull($this->db->table('room')->where('id',$retired)->value('price'));
        $snapshot=$this->db->table('hotel_room_type')->orderBy('id')->get()->toJson().$this->db->table('room')->orderBy('id')->get()->toJson().$this->db->table('hotel')->orderBy('id')->get()->toJson();
        $again=app(CatalogCompletionService::class)->apply();
        $this->assertSame(0,$again['summary']['types_to_price']);$this->assertSame(0,$again['summary']['rooms_made_bookable']);$this->assertSame(0,$again['summary']['hotels_changed']);
        $this->assertSame($snapshot,$this->db->table('hotel_room_type')->orderBy('id')->get()->toJson().$this->db->table('room')->orderBy('id')->get()->toJson().$this->db->table('hotel')->orderBy('id')->get()->toJson());
        $this->assertSame(3,$this->db->table('hotel_room_type_evidence')->count());
        $this->assertSame(0,$first['gaps']['types_without_price']);
    }

    public function test_archived_types_are_never_priced_or_enabled(): void
    {
        $archived=$this->type(30,1,'Old Villa',null,3,'archived');
        app(CatalogCompletionService::class)->apply();
        $row=$this->db->table('hotel_room_type')->where('id',$archived)->first();
        $this->assertNull($row->base_price);$this->assertSame('archived',$row->status);
    }

    public function test_tiers_order_room_categories_sensibly(): void
    {
        $s=app(CatalogCompletionService::class);
        $this->assertLessThan($s->tier('Standard Room'),$s->tier('8 Beds Female Dorm'));
        $this->assertLessThan($s->tier('Deluxe Room'),$s->tier('Standard Room'));
        $this->assertLessThan($s->tier('Suite'),$s->tier('Premium Room'));
        $this->assertLessThan($s->tier('Two Bedroom Villa'),$s->tier('Suite'));
        $this->assertLessThan($s->tier('Three Bedroom Beach Pool Villa'),$s->tier('Two Bedroom Beach Pool Villa'));
        $this->assertLessThan($s->tier('Presidential Suite'),$s->tier('Three Bedroom Beach Pool Villa'));
    }
}
