<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Services\Payments\PayOSClient;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\HotelRoomTypeFixture;
use Tests\TestCase;

class CarPaymentTest extends TestCase
{
    private $db;
    private array $links = [];
    private int $car;

    protected function setUp(): void
    {
        parent::setUp();$this->db=HotelRoomTypeFixture::initialize();HotelRoomTypeFixture::migrate();
        foreach(['2026_10_12_000005_replace_booking_status_unique','2026_10_26_000001_create_local_booking_demo_audit','2026_10_31_000004_create_booking_demo_reconciliation','2026_10_31_000005_create_booking_demo_payment_notices',
            '2026_12_13_000001_create_payos_payment_links','2026_12_13_000002_add_payos_receiver_details','2026_12_13_000007_create_car_rental_tables','2026_12_13_000008_create_car_payment_link'] as $m)(require base_path('database/migrations/'.$m.'.php'))->up();
        $this->db->table('customer')->insert(['id'=>3,'name'=>'Other customer','email'=>'other@example.test','role'=>'user']);
        config(['booking-demo.local_enabled'=>true,'app.url'=>'http://localhost','logging.channels.stderr.level'=>'critical','services.payos'=>['enabled'=>true,'client_id'=>'cid','api_key'=>'key','checksum_key'=>'checksum-test','base_url'=>'https://api-merchant.payos.vn','return_base_url'=>null,'timeout'=>5]]);
        $this->withoutVite();
        $client=new PayOSClient;
        $sign=fn(array $d)=>['code'=>'00','desc'=>'success','data'=>$d,'signature'=>$client->objectSignature($d)];
        Http::fake(['api-merchant.payos.vn/*'=>function(HttpRequest $r)use($sign){
            $path=parse_url($r->url(),PHP_URL_PATH);
            if($r->method()==='POST'&&$path==='/v2/payment-requests'){$b=$r->data();$this->links[(string)$b['orderCode']]=['status'=>'PENDING','amountPaid'=>0,'amount'=>$b['amount']];
                return Http::response($sign(['bin'=>'970422','accountNumber'=>'0123456789','accountName'=>'ANGEL TEST','amount'=>$b['amount'],'description'=>$b['description'],'orderCode'=>$b['orderCode'],'currency'=>'VND','paymentLinkId'=>'pl'.$b['orderCode'],'status'=>'PENDING','expiredAt'=>$b['expiredAt'],'checkoutUrl'=>'https://pay.payos.vn/web/x','qrCode'=>'00020101'.$b['orderCode']]));}
            if(preg_match('~^/v2/payment-requests/(\d+)(/cancel)?$~',$path,$m)){$l=$this->links[$m[1]]??null;if(!$l)return Http::response(['code'=>'101','desc'=>'x'],200);if(!empty($m[2])){$this->links[$m[1]]['status']='CANCELLED';$l=$this->links[$m[1]];}
                return Http::response($sign(['id'=>'pl'.$m[1],'orderCode'=>(int)$m[1],'amount'=>$l['amount'],'amountPaid'=>$l['amountPaid'],'amountRemaining'=>$l['amount']-$l['amountPaid'],'status'=>$l['status'],'createdAt'=>'2026-12-13T10:00:00+07:00','transactions'=>[],'cancellationReason'=>null,'canceledAt'=>null]));}
            return Http::response(['code'=>'99'],404);
        }]);
        $loc=(int)$this->db->table('location')->value('id');
        $this->car=(int)$this->db->table('car_vehicle')->insertGetId(['location_id'=>$loc,'name'=>'Toyota Vios','category'=>'sedan','seats'=>5,'price_per_day'=>600000,'quantity'=>1,'status'=>'active']);
    }

    private function actor(int $id=2): void
    {
        $u=Customer::findOrFail($id);$u->withAccessToken(new PersonalAccessToken(['name'=>'customer_token','abilities'=>['*']]));$this->actingAs($u,'sanctum');
    }

    private function order(int $customer=2,array $x=[]): int
    {
        $this->actor($customer);
        $a=now('Asia/Ho_Chi_Minh')->addDays(3)->format('Y-m-d 09:00');$b=now('Asia/Ho_Chi_Minh')->addDays(5)->format('Y-m-d 09:00');
        return $this->postJson('http://localhost/api/cars/orders',array_replace(['vehicle_id'=>$this->car,'journey_type'=>'self-drive','pickup_location'=>'Sân bay','contact_name'=>'An','contact_phone'=>'0912345678','pickup_at'=>$a,'dropoff_at'=>$b],$x))->assertCreated()->json('data.id');
    }

    private function pay(string $code,int $amount): void { $this->links[$code]['amountPaid']=$amount;$this->links[$code]['status']=$amount>=$this->links[$code]['amount']?'PAID':'UNDERPAID'; }

    public function test_link_matches_the_order_is_reused_and_private(): void
    {
        $id=$this->order();
        $l=$this->postJson('http://localhost/api/cars/orders/'.$id.'/payos')->assertOk()->assertJsonPath('amount',1200000)->assertJsonPath('description','Thanh toan thue xe')->json();
        $this->assertSame(['970422','0123456789'],[$l['bank_bin'],$l['account_number']]);
        $this->postJson('http://localhost/api/cars/orders/'.$id.'/payos')->assertOk()->assertJsonPath('order_code',$l['order_code']);
        Http::assertSentCount(1);
        $this->actor(3);$this->postJson('http://localhost/api/cars/orders/'.$id.'/payos')->assertNotFound();$this->getJson('http://localhost/api/cars/orders/'.$id.'/payos')->assertNotFound();
        $this->actor();$this->postJson('http://localhost/api/cars/orders/'.$id.'/cancel')->assertOk();$this->postJson('http://localhost/api/cars/orders/'.$id.'/payos')->assertStatus(409);
    }

    public function test_full_payment_confirms_the_order_and_underpayment_only_flags_it(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $id=$this->order();$code=$this->postJson('http://localhost/api/cars/orders/'.$id.'/payos')->json('order_code');
        $this->getJson('http://localhost/api/cars/orders/'.$id.'/invoice')->assertStatus(409);
        $this->pay($code,500000);
        \Illuminate\Support\Facades\Mail::assertNothingSent();
        $this->getJson('http://localhost/api/cars/orders/'.$id.'/payos?fresh=1')->assertOk()->assertJsonPath('order_status','pending')->assertJsonPath('link.status','UNDERPAID');
        $this->assertStringContainsString('thiếu',$this->db->table('car_order')->where('id',$id)->value('payment_issue'));
        $this->pay($code,1200000);
        $this->db->table('car_payment_link')->update(['last_synced_at'=>now()->subMinute()]);   // qua ngưỡng hỏi lại payOS
        $this->getJson('http://localhost/api/cars/orders/'.$id.'/payos?fresh=1')->assertOk()->assertJsonPath('order_status','confirmed');
        $row=$this->db->table('car_order')->find($id);$this->assertSame('confirmed',$row->status);$this->assertNotNull($row->paid_at);$this->assertNull($row->payment_issue);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\CarOrderConfirmed::class,1);
        $pdf=$this->get('http://localhost/api/cars/orders/'.$id.'/invoice')->assertOk();$this->assertStringStartsWith('%PDF',$pdf->getContent());
    }

    public function test_webhook_needs_a_valid_signature_and_ignores_unknown_orders(): void
    {
        $id=$this->order();$code=$this->postJson('http://localhost/api/cars/orders/'.$id.'/payos')->json('order_code');$this->pay($code,1200000);
        $client=new PayOSClient;$data=['orderCode'=>(int)$code,'amount'=>1200000,'description'=>'x','accountNumber'=>'1','reference'=>'FT1','transactionDateTime'=>'2026-12-13 10:00:00','currency'=>'VND','paymentLinkId'=>'pl','code'=>'00','desc'=>'success'];
        $this->postJson('http://localhost/api/payos/webhook',['code'=>'00','desc'=>'success','success'=>true,'data'=>$data,'signature'=>str_repeat('0',64)])->assertStatus(400);
        $this->assertSame('pending',$this->db->table('car_order')->where('id',$id)->value('status'));
        $this->postJson('http://localhost/api/payos/webhook',['code'=>'00','desc'=>'success','success'=>true,'data'=>$data,'signature'=>$client->objectSignature($data)])->assertOk();
        $this->assertSame('confirmed',$this->db->table('car_order')->where('id',$id)->value('status'));
        $other=[...$data,'orderCode'=>123456789012];
        $this->postJson('http://localhost/api/payos/webhook',['code'=>'00','desc'=>'success','success'=>true,'data'=>$other,'signature'=>$client->objectSignature($other)])->assertOk();
    }

    public function test_money_after_the_hold_ended_confirms_only_if_the_car_is_still_free(): void
    {
        $id=$this->order();$code=$this->postJson('http://localhost/api/cars/orders/'.$id.'/payos')->json('order_code');
        $past=now('Asia/Ho_Chi_Minh')->subMinute()->format('Y-m-d H:i:s');
        $this->db->table('car_order')->where('id',$id)->update(['expires_at'=>$past,'status'=>'expired']);
        $this->pay($code,1200000);
        app(\App\Services\Payments\CarPayOSService::class)->sync($this->db->table('car_payment_link')->where('order_code',$code)->first());
        $this->assertSame('confirmed',$this->db->table('car_order')->where('id',$id)->value('status'));       // xe vẫn trống: xác nhận
        // Lần hai: xe đã bị người khác giữ → không xác nhận, ghi để đối soát.
        $this->db->table('car_payment_link')->delete();$this->db->table('car_order')->delete();
        $first=$this->order();$code1=$this->postJson('http://localhost/api/cars/orders/'.$first.'/payos')->json('order_code');
        $this->db->table('car_order')->where('id',$first)->update(['expires_at'=>$past,'status'=>'expired']);
        $this->order(3);                                                                                         // người khác đặt đúng giờ đó
        $this->pay($code1,1200000);
        app(\App\Services\Payments\CarPayOSService::class)->sync($this->db->table('car_payment_link')->where('order_code',$code1)->first());
        $row=$this->db->table('car_order')->find($first);$this->assertSame('expired',$row->status);$this->assertStringContainsString('đối soát',$row->payment_issue);
    }

    public function test_disabled_payos_answers_503_and_the_page_can_say_so(): void
    {
        config(['services.payos.enabled'=>false]);$id=$this->order();
        $this->postJson('http://localhost/api/cars/orders/'.$id.'/payos')->assertStatus(503);
        $this->getJson('http://localhost/api/cars/payment')->assertOk()->assertJsonPath('enabled',false);
    }
}
