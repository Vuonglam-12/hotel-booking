<?php
namespace Tests\Feature;

use App\Models\Customer;
use App\Services\LocalBookingDemoService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\HotelRoomTypeFixture;
use Tests\TestCase;

/** One customer, one hotel, the same dates: how many orders may be active at once. */
class BookingSameStayTest extends TestCase
{
    private $db;
    private string $in;
    private string $out;

    protected function setUp(): void
    {
        parent::setUp();$this->db=HotelRoomTypeFixture::initialize();HotelRoomTypeFixture::migrate();
        foreach(['2026_10_12_000005_replace_booking_status_unique','2026_10_26_000001_create_local_booking_demo_audit','2026_10_31_000004_create_booking_demo_reconciliation',
            '2026_10_31_000005_create_booking_demo_payment_notices','2026_11_02_000001_allow_rooms_pending_price','2026_12_13_000003_allow_more_orders_for_same_stay'] as $m)(require base_path('database/migrations/'.$m.'.php'))->up();
        config(['booking-demo.local_enabled'=>true,'app.url'=>'http://localhost','logging.channels.stderr.level'=>'critical']);$this->withoutVite();Mail::fake();Http::preventStrayRequests();
        $this->in=date('Y-m-d',strtotime('+20 days'));$this->out=date('Y-m-d',strtotime('+22 days'));
        foreach([20,21] as $t){
            $this->db->table('room_type')->insertOrIgnore(['id'=>$t,'name'=>'Type '.$t,'capacity'=>2,'base_price'=>'1000000.00','description'=>'x','bed_type'=>'King']);
            $this->db->table('hotel_room_type')->insert(['hotel_id'=>1,'room_type_id'=>$t,'name'=>'Type '.$t,'base_price'=>'1000000.00','capacity'=>2,'amenities'=>'[]','status'=>'active']);
            for($i=0;$i<3;$i++)$this->db->table('room')->insert(['hotel_id'=>1,'room_type_id'=>$t,'room_number'=>$t.'0'.$i,'floor'=>1,'price'=>'1000000.00','capacity'=>2,'status'=>'available','catalog_retired'=>false]);
        }
        $u=Customer::findOrFail(2);$u->withAccessToken(new PersonalAccessToken(['name'=>'customer_token','abilities'=>['*']]));$this->actingAs($u,'sanctum');
    }

    private function order(int $type,int $quantity=1)
    {
        return $this->postJson('http://localhost/api/bookings',['hotel_id'=>1,'room_type_id'=>$type,'quantity'=>$quantity,'num_guests'=>2,'check_in'=>$this->in,'check_out'=>$this->out,'request_key'=>bin2hex(random_bytes(12))]);
    }

    private function pay(int $bookingId): void
    {
        $payment=$this->db->table('payment')->where('booking_id',$bookingId)->value('id');
        app(LocalBookingDemoService::class)->confirmGatewayPayment($bookingId,(int)$payment,$this->db->table('booking')->where('id',$bookingId)->value('total_price'),'test:'.$bookingId,'payos',false);
    }

    public function test_another_room_type_for_the_same_hotel_and_dates_is_allowed(): void
    {
        $first=$this->order(20)->assertCreated()->json('booking_id');
        $second=$this->order(21)->assertCreated()->json('booking_id');
        $this->assertNotSame($first,$second);
        $this->assertSame(2,$this->db->table('booking')->where('customer_id',2)->where('status','pending')->count());
    }

    public function test_an_unpaid_duplicate_of_the_same_type_is_still_refused_with_a_clear_reason(): void
    {
        $this->order(20)->assertCreated();
        $this->order(20)->assertStatus(409)->assertJsonPath('message',fn($m)=>str_contains($m,'chờ thanh toán cho loại phòng này')&&str_contains($m,'chọn loại phòng khác để đặt thêm'));
        $this->assertSame(1,$this->db->table('booking')->where('customer_id',2)->count());
    }

    public function test_after_paying_more_rooms_of_the_same_type_can_be_ordered(): void
    {
        $first=$this->order(20)->assertCreated()->json('booking_id');
        $this->pay($first);
        $this->assertSame('confirmed',$this->db->table('booking')->where('id',$first)->value('status'));
        $second=$this->order(20)->assertCreated()->json('booking_id');          // paid order no longer blocks
        $this->order(20)->assertStatus(409);                                       // but the new unpaid one does
        $this->pay($second);
        $this->order(20)->assertCreated();                                         // and again after it is paid
        $this->assertSame(1000000000+$second,(int)$this->db->table('booking')->where('id',$second)->value('duplicate_scope'));
    }

    public function test_cancelled_orders_free_the_slot_and_stock_is_still_respected(): void
    {
        $first=$this->order(20,3)->assertCreated()->json('booking_id');          // all 3 rooms held
        $this->postJson('http://localhost/api/bookings/'.$first.'/cancel')->assertOk();
        $second=$this->order(20,2)->assertCreated()->json('booking_id');         // same type again after cancelling
        $this->order(20)->assertStatus(409);                                       // an unpaid order of this type exists
        $this->pay($second);
        $this->order(20,2)->assertStatus(422);                                     // only 1 room left: stock, not the duplicate rule, refuses
        $this->order(20,1)->assertCreated();                                       // the last room is still orderable
    }

    public function test_pending_order_cap_still_applies_to_orders_for_the_same_stay(): void
    {
        $this->order(20)->assertCreated();$this->order(21)->assertCreated();
        $this->db->table('room_type')->insertOrIgnore(['id'=>22,'name'=>'Type 22','capacity'=>2,'base_price'=>'1000000.00','description'=>'x','bed_type'=>'King']);
        $this->db->table('hotel_room_type')->insert(['hotel_id'=>1,'room_type_id'=>22,'name'=>'Type 22','base_price'=>'1000000.00','capacity'=>2,'amenities'=>'[]','status'=>'active']);
        $this->db->table('room')->insert(['hotel_id'=>1,'room_type_id'=>22,'room_number'=>'2200','floor'=>1,'price'=>'1000000.00','capacity'=>2,'status'=>'available','catalog_retired'=>false]);
        $this->order(22)->assertCreated();
        $this->order(1)->assertStatus(422)->assertJsonPath('message',fn($m)=>str_contains($m,'tối đa 3 đơn chờ thanh toán'));
    }

    public function test_database_itself_allows_different_types_and_refuses_same_unpaid_type(): void
    {
        $row=fn(?int $scope)=>$this->db->table('booking')->insertGetId(['customer_id'=>3,'hotel_id'=>1,'check_in'=>$this->in,'check_out'=>$this->out,'num_guests'=>1,'total_price'=>'1.00','status'=>'pending','duplicate_scope'=>$scope]);
        $this->db->table('customer')->insertOrIgnore(['id'=>3,'name'=>'Third','email'=>'third@example.test','role'=>'user']);
        $row(20);$row(21);                                                          // different types: fine
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        $row(20);                                                                   // same type, both unpaid: refused by the index
    }

    public function test_orders_without_scope_keep_the_old_one_per_stay_rule(): void
    {
        $row=fn()=>$this->db->table('booking')->insertGetId(['customer_id'=>3,'hotel_id'=>1,'check_in'=>$this->in,'check_out'=>$this->out,'num_guests'=>1,'total_price'=>'1.00','status'=>'confirmed']);
        $this->db->table('customer')->insertOrIgnore(['id'=>3,'name'=>'Third','email'=>'third@example.test','role'=>'user']);
        $row();
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        $row();                                                                     // legacy / V2 inserts behave exactly as before
    }

    public function test_migration_is_repeatable_and_reversible_when_history_allows(): void
    {
        (require base_path('database/migrations/2026_12_13_000003_allow_more_orders_for_same_stay.php'))->up();   // second run changes nothing
        $this->order(20)->assertCreated();
        $this->assertSame(1,$this->db->table('booking')->where('status','pending')->count());
        (require base_path('database/migrations/2026_12_13_000003_allow_more_orders_for_same_stay.php'))->down();
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('booking','duplicate_scope'));
        $key=$this->db->selectOne("SELECT GENERATION_EXPRESSION expr FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='booking' AND COLUMN_NAME='active_duplicate_key'");
        $this->assertStringContainsString('confirmed',$key->expr);
        $this->assertCount(5,$this->db->select('SHOW INDEX FROM booking WHERE Key_name=?',['uq_booking_active']));
    }
}
