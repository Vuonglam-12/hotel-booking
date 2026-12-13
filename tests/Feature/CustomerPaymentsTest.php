<?php
namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PayosPaymentLink;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\HotelRoomTypeFixture;
use Tests\TestCase;

class CustomerPaymentsTest extends TestCase
{
    private $db;
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();$this->db=HotelRoomTypeFixture::initialize();HotelRoomTypeFixture::migrate();
        foreach(['2026_10_12_000005_replace_booking_status_unique','2026_10_26_000001_create_local_booking_demo_audit','2026_10_31_000004_create_booking_demo_reconciliation',
            '2026_10_31_000005_create_booking_demo_payment_notices','2026_12_13_000001_create_payos_payment_links'] as $m)(require base_path('database/migrations/'.$m.'.php'))->up();
        $this->db->table('customer')->insert(['id'=>3,'name'=>'Other customer','email'=>'other@example.test','role'=>'user']);
        config(['booking-demo.local_enabled'=>true,'app.url'=>'http://localhost','logging.channels.stderr.level'=>'critical']);
        $this->withoutVite();Http::preventStrayRequests();
    }

    private function actor(int $id): void
    {
        $u=Customer::findOrFail($id);$u->withAccessToken(new PersonalAccessToken(['name'=>'customer_token','abilities'=>['*']]));$this->actingAs($u,'sanctum');
    }

    /** One booking with one payment row, in any state. */
    private function order(int $customer,string $bookingStatus,string $paymentStatus,string $holdSql='DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 10 MINUTE)',string $method='demo',string $ref='DEMO_LOCAL_1_x'): array
    {
        $in=date('Y-m-d',strtotime('2031-01-01 +'.($this->seq*3).' days'));$out=date('Y-m-d',strtotime($in.' +2 days'));$this->seq++; // distinct stay: one active order per customer/hotel/dates
        $booking=$this->db->table('booking')->insertGetId(['customer_id'=>$customer,'hotel_id'=>1,'check_in'=>$in,'check_out'=>$out,'num_guests'=>2,'total_price'=>'1600000.00',
            'status'=>$bookingStatus,'expires_at'=>\DB::raw($holdSql)]);
        $payment=$this->db->table('payment')->insertGetId(['booking_id'=>$booking,'amount'=>'1600000.00','payment_method'=>$method,'payment_status'=>$paymentStatus,
            'transaction_id'=>$ref.$booking,'paid_at'=>$paymentStatus==='success'?\DB::raw('CURRENT_TIMESTAMP'):null,'created_at'=>\DB::raw('CURRENT_TIMESTAMP')]);
        return [$booking,$payment];
    }

    public function test_requires_login_and_lists_only_own_payments(): void
    {
        $this->getJson('http://localhost/api/payments/my')->assertUnauthorized();
        [$mine]=$this->order(2,'confirmed','success');
        $this->order(3,'confirmed','success');
        $this->actor(2);
        $rows=$this->getJson('http://localhost/api/payments/my')->assertOk()->assertJsonPath('total',1)->json('data');
        $this->assertSame($mine,$rows[0]['booking_id']);$this->assertSame('Hotel 1',$rows[0]['hotel']);
        $this->assertSame('2031-01-01',$rows[0]['check_in']);$this->assertSame('success',$rows[0]['status_key']);
        $this->assertSame('Đã thanh toán',$rows[0]['status']);$this->assertSame('Chuyển khoản ngân hàng',$rows[0]['method']);
        $this->assertStringStartsWith('ANGEL-PAY-',$rows[0]['reference']);$this->assertFalse($rows[0]['can_pay']);
        $this->assertStringNotContainsString('DEMO',json_encode($rows));
    }

    public function test_open_order_can_be_paid_and_dead_orders_cannot(): void
    {
        [$open]=$this->order(2,'pending','pending');
        [$late]=$this->order(2,'pending','pending','DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 1 MINUTE)');
        [$cancelled]=$this->order(2,'cancelled','pending');
        [$reconcile]=$this->order(2,'cancelled','success');
        $this->actor(2);
        $byBooking=collect($this->getJson('http://localhost/api/payments/my')->assertOk()->json('data'))->keyBy('booking_id');
        $this->assertTrue($byBooking[$open]['can_pay']);$this->assertSame('/payments/bookings/'.$open,$byBooking[$open]['pay_url']);
        $this->assertNotNull($byBooking[$open]['hold_until_utc']);$this->assertSame('Chờ thanh toán',$byBooking[$open]['status']);
        foreach([$late,$cancelled] as $id){$this->assertFalse($byBooking[$id]['can_pay']);$this->assertNull($byBooking[$id]['pay_url']);$this->assertSame('expired',$byBooking[$id]['status_key']);}
        $this->assertSame('reconciliation',$byBooking[$reconcile]['status_key']);$this->assertFalse($byBooking[$reconcile]['can_pay']);
    }

    public function test_payos_payments_are_labelled_and_the_model_links_back(): void
    {
        [$booking,$payment]=$this->order(2,'pending','pending');
        $link=PayosPaymentLink::create(['booking_id'=>$booking,'payment_id'=>$payment,'order_code'=>123456789012,'amount'=>1600000,'description'=>'AG'.$booking,
            'checkout_url'=>'https://pay.payos.vn/x','qr_code'=>'0002','status'=>'PENDING','expires_at_epoch'=>time()+600]);
        $this->assertSame($payment,$link->payment->id);$this->assertSame($booking,$link->booking->id);
        $this->assertSame($link->id,\App\Models\Payment::findOrFail($payment)->payosLinks->first()->id);
        $this->actor(2);
        $this->getJson('http://localhost/api/payments/my')->assertOk()->assertJsonPath('data.0.method','payOS · QR ngân hàng');
    }

    public function test_paginates_newest_first(): void
    {
        for($i=0;$i<17;$i++)$this->order(2,'confirmed','success');
        $this->actor(2);
        $first=$this->getJson('http://localhost/api/payments/my')->assertOk()->assertJsonPath('total',17)->assertJsonPath('last_page',2)->json('data');
        $this->assertCount(15,$first);$this->assertGreaterThan($first[14]['payment_id'],$first[0]['payment_id']);
        $this->assertCount(2,$this->getJson('http://localhost/api/payments/my?page=2')->assertOk()->json('data'));
    }

    public function test_payments_tab_has_its_own_nav_item_and_booking_history_is_not_highlighted_while_paying(): void
    {
        $html=$this->get('http://localhost/payments')->assertOk()->assertSee('Thanh toán')->getContent();
        $this->assertMatchesRegularExpression('~data-nav="payments" class="sidebar-nav-item active"~',$html);
        $this->assertDoesNotMatchRegularExpression('~data-nav="bookings" class="sidebar-nav-item active"~',$html);
        [$booking]=$this->order(2,'pending','pending');
        $this->actor(2);
        $pay=$this->get('http://localhost/payments/bookings/'.$booking)->assertOk()->assertSee('← Tất cả thanh toán')->getContent();
        $this->assertMatchesRegularExpression('~data-nav="payments" class="sidebar-nav-item active"~',$pay);
        $this->assertDoesNotMatchRegularExpression('~data-nav="bookings" class="sidebar-nav-item active"~',$pay);
        $history=$this->get('http://localhost/bookings')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~data-nav="bookings" class="sidebar-nav-item active"~',$history);
        $this->assertDoesNotMatchRegularExpression('~data-nav="payments" class="sidebar-nav-item active"~',$history);
    }
}
