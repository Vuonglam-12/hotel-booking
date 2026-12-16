<?php
namespace Tests\Feature;

use App\Services\RoomAvailabilityService;
use Illuminate\Support\Facades\Http;
use Tests\Support\HotelRoomTypeFixture;
use Tests\TestCase;

class StayOptionsTest extends TestCase
{
    private $db;
    private string $in;
    private string $out;

    protected function setUp(): void
    {
        parent::setUp();$this->db=HotelRoomTypeFixture::initialize();HotelRoomTypeFixture::migrate();
        foreach(['2026_10_12_000005_replace_booking_status_unique','2026_10_26_000001_create_local_booking_demo_audit','2026_10_31_000004_allow_verified_room_catalog_without_rates','2026_11_02_000001_allow_rooms_pending_price'] as $m)(require base_path('database/migrations/'.$m.'.php'))->up();
        if(is_file(base_path('database/migrations/2026_12_11_000003_create_hotel_sale_table.php')))(require base_path('database/migrations/2026_12_11_000003_create_hotel_sale_table.php'))->up();
        config(['booking-demo.local_enabled'=>true,'app.url'=>'http://localhost','logging.channels.stderr.level'=>'critical']);$this->withoutVite();Http::preventStrayRequests();
        $this->in=date('Y-m-d',strtotime('+20 days'));$this->out=date('Y-m-d',strtotime('+23 days'));
        for($t=20;$t<=26;$t++){
            $this->db->table('room_type')->insertOrIgnore(['id'=>$t,'name'=>'Type '.$t,'capacity'=>2,'base_price'=>'1000000.00','description'=>'x','bed_type'=>'King']);
            $this->db->table('hotel_room_type')->insert(['hotel_id'=>1,'room_type_id'=>$t,'name'=>'Type '.$t,'base_price'=>$t===25?null:(string)(900000+$t*10000).'.00','capacity'=>2,'amenities'=>'[]','status'=>$t===26?'inactive':'active']);
            for($i=0;$i<3;$i++)$this->db->table('room')->insert(['hotel_id'=>1,'room_type_id'=>$t,'room_number'=>$t.'0'.$i,'floor'=>1,'price'=>$t===25?null:'1000000.00','capacity'=>2,'status'=>'available','catalog_retired'=>false]);
        }
        $rate=fn(int $type,string $kind,string $from,string $to,string $price,string $mode,string $label)=>$this->db->table('hotel_room_rate')->insert(['hotel_id'=>1,'room_type_id'=>$type,'kind'=>$kind,'start_date'=>$from,'end_date'=>$to,'price'=>$price,'amount_mode'=>$mode,'label'=>$label]);
        $rate(20,'season',date('Y-m-d',strtotime('+10 days')),date('Y-m-d',strtotime('+40 days')),'150000','surcharge','Mùa cao điểm');
        $rate(21,'day',$this->in,$this->in,'2000000','replacement','Ngày lễ');
        $rate(22,'season',$this->in,$this->out,'100000','surcharge','Mùa A');   // two overlapping seasons: pricing must refuse this type, not the page
        $rate(22,'season',$this->in,$this->out,'200000','surcharge','Mùa B');
    }

    private function booking(int $type,int $rooms,string $status,string $in,string $out,?int $holdExpiresEpoch=null): int
    {
        $customer=100+(int)$this->db->table('customer')->count(); // one active order per customer/hotel/dates, so every sample order has its own customer
        $this->db->table('customer')->insert(['id'=>$customer,'name'=>'C'.$customer,'email'=>'c'.$customer.'@example.test','role'=>'user']);
        $id=$this->db->table('booking')->insertGetId(['customer_id'=>$customer,'hotel_id'=>1,'check_in'=>$in,'check_out'=>$out,'num_guests'=>2,'total_price'=>'1.00','status'=>$status]);
        $this->db->table('booking_room')->insert(['booking_id'=>$id,'room_type_id'=>$type,'room_id'=>null,'quantity'=>$rooms,'nights'=>3,'price_at_booking'=>'1.00']);
        if($holdExpiresEpoch!==null)$this->db->table('booking_demo')->insert(['booking_id'=>$id,'customer_id'=>$customer,'request_key'=>bin2hex(random_bytes(8)),'request_hash'=>str_repeat('a',64),'room_name'=>'x','expires_at_epoch'=>$holdExpiresEpoch,'created_at_epoch'=>time()]);
        return $id;
    }

    public function test_one_request_gives_exactly_what_rooms_and_every_quote_call_gave(): void
    {
        // Mixed stock: 2 rooms confirmed, 1 live hold, 1 lapsed hold (must not count), 1 cancelled (must not count).
        $this->booking(23,2,'confirmed',$this->in,$this->out);
        $this->booking(24,1,'pending',$this->in,$this->out,time()+600);
        $this->booking(24,1,'pending',$this->in,$this->out,time()-5);
        $this->booking(21,3,'cancelled',$this->in,$this->out);
        $this->booking(20,1,'confirmed',date('Y-m-d',strtotime($this->in.' -2 days')),date('Y-m-d',strtotime($this->in.' +1 day')));
        foreach([1,2,3] as $quantity){
            $batch=$this->getJson("http://localhost/api/hotels/1/stay-options?check_in={$this->in}&check_out={$this->out}&quantity=$quantity")->assertOk()->assertHeader('Cache-Control')->json('types');
            $rooms=collect($this->getJson("http://localhost/api/hotels/1/rooms?check_in={$this->in}&check_out={$this->out}")->assertOk()->json())->groupBy('room_type_id');
            $this->assertEqualsCanonicalizing([1,20,21,22,23,24,25],array_map('intval',array_keys($batch)),'inactive type 26 is not offered');
            foreach($batch as $typeId=>$row){
                $this->assertSame((int)$rooms[$typeId][0]['available_rooms'],$row['available_rooms'],"stock of type $typeId");
                $this->assertSame((int)$rooms[$typeId][0]['total_rooms'],$row['total_rooms']);
                $single=$this->getJson("http://localhost/api/hotels/1/room-types/$typeId/quote?check_in={$this->in}&check_out={$this->out}&quantity=$quantity");
                if($single->status()===200){
                    $this->assertSame($single->json(),$row['quote'],"quote of type $typeId x$quantity is identical, including quote_hash");
                    $this->assertNull($row['error']);
                }else{
                    $this->assertNull($row['quote'],"type $typeId has no quote when the single call is refused");
                    $this->assertNotEmpty($row['error']);
                }
            }
        }
    }

    public function test_known_cases_are_priced_and_refused_like_before(): void
    {
        $types=$this->getJson("http://localhost/api/hotels/1/stay-options?check_in={$this->in}&check_out={$this->out}&quantity=2")->assertOk()->json('types');
        $this->assertSame('surcharge',$types[20]['quote']['nightly_rates'][0]['amount_mode']);
        $this->assertSame('2000000.00',$types[21]['quote']['nightly_rates'][0]['unit_price'],'day price replaces the base on that night');
        $this->assertNull($types[22]['quote']);$this->assertStringContainsString('chồng chéo',$types[22]['error'],'overlapping seasons refuse that type only');
        $this->assertNotNull($types[23]['quote']);
        $this->assertNull($types[25]['quote']);$this->assertStringContainsString('Giá phòng chưa nhập',$types[25]['error']);
        $this->assertSame(3,$types[23]['available_rooms']);
        $this->assertSame('6780000.00',$types[23]['quote']['total_price']);  // 3 nights x 1.130.000 x 2 rooms
    }

    public function test_bulk_availability_matches_the_per_type_service_on_every_type(): void
    {
        $this->booking(23,2,'confirmed',$this->in,$this->out);
        $this->booking(24,1,'pending',$this->in,$this->out,time()+600);
        $svc=app(RoomAvailabilityService::class);
        $bulk=$svc->forHotelTypes(1,[20,21,22,23,24,25,26,1],$this->in,$this->out);
        foreach([20,21,22,23,24,25,26,1] as $t)$this->assertEquals($svc->forTypeWithRooms(1,$t,$this->in,$this->out),$bulk[$t],"type $t");
    }

    public function test_input_is_validated_and_inactive_hotels_are_hidden(): void
    {
        $base='http://localhost/api/hotels/1/stay-options';
        $this->getJson($base.'?check_in='.date('Y-m-d',strtotime('-1 day')).'&check_out='.$this->out)->assertStatus(422);
        $this->getJson($base."?check_in={$this->out}&check_out={$this->in}")->assertStatus(422);
        $this->getJson($base."?check_in={$this->in}&check_out={$this->out}&quantity=11")->assertStatus(422);
        $this->getJson($base)->assertStatus(422);
        $this->db->table('hotel')->where('id',1)->update(['status'=>'inactive']);
        $this->getJson($base."?check_in={$this->in}&check_out={$this->out}")->assertNotFound();
    }
}
