<?php
namespace Tests\Feature;

use App\Models\Customer;
use App\Services\Payments\PayOSClient;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\HotelRoomTypeFixture;
use Tests\TestCase;

class PayOSPaymentTest extends TestCase
{
    private $db;
    private array $links = []; // fake payOS state: orderCode => ['status','amountPaid','amount']
    private bool $badSignature = false;

    protected function setUp(): void
    {
        parent::setUp();$this->db=HotelRoomTypeFixture::initialize();HotelRoomTypeFixture::migrate();
        foreach(['2026_10_12_000005_replace_booking_status_unique','2026_10_26_000001_create_local_booking_demo_audit','2026_10_31_000004_create_booking_demo_reconciliation',
            '2026_10_31_000005_create_booking_demo_payment_notices','2026_12_13_000001_create_payos_payment_links','2026_12_13_000002_add_payos_receiver_details'] as $m)(require base_path('database/migrations/'.$m.'.php'))->up();
        $this->db->table('customer')->insert(['id'=>3,'name'=>'Other customer','email'=>'other@example.test','role'=>'user']);
        $this->db->table('hotel_room_type')->where('hotel_id',1)->where('room_type_id',1)->update(['base_price'=>'800000.00']);
        config(['booking-demo.local_enabled'=>true,'app.url'=>'http://localhost','app.debug'=>true,'logging.channels.stderr.level'=>'critical',
            'services.payos'=>['enabled'=>false,'client_id'=>'cid-test','api_key'=>'key-test','checksum_key'=>'checksum-test','base_url'=>'https://api-merchant.payos.vn','return_base_url'=>null,'timeout'=>5]]);
        $this->withoutVite();Mail::fake();Http::preventStrayRequests();$this->actor();
    }

    private function actor(int $id=2): void
    {
        $u=Customer::findOrFail($id);$u->withAccessToken(new PersonalAccessToken(['name'=>'customer_token','abilities'=>['*']]));$this->actingAs($u,'sanctum');
    }

    private function enable(): void
    {
        config(['services.payos.enabled'=>true]);
        $client=new PayOSClient;
        $sign=fn(array $data)=>['code'=>'00','desc'=>'success','data'=>$data,'signature'=>$this->badSignature?str_repeat('0',64):$client->objectSignature($data)];
        Http::fake(['api-merchant.payos.vn/*'=>function(HttpRequest $r)use($sign){
            $path=parse_url($r->url(),PHP_URL_PATH);
            if($r->method()==='POST'&&$path==='/v2/payment-requests'){
                $b=$r->data();$this->links[(string)$b['orderCode']]=['status'=>'PENDING','amountPaid'=>0,'amount'=>$b['amount']];
                return Http::response($sign(['bin'=>'970422','accountNumber'=>'0123456789','accountName'=>'ANGEL TEST','amount'=>$b['amount'],'description'=>$b['description'],
                    'orderCode'=>$b['orderCode'],'currency'=>'VND','paymentLinkId'=>'pl'.$b['orderCode'],'status'=>'PENDING','expiredAt'=>$b['expiredAt'],
                    'checkoutUrl'=>'https://pay.payos.vn/web/pl'.$b['orderCode'],'qrCode'=>'00020101021238570010A000000727'.$b['orderCode']]));
            }
            if(preg_match('~^/v2/payment-requests/(\d+)(/cancel)?$~',$path,$m)){
                $l=$this->links[$m[1]]??null;if(!$l)return Http::response(['code'=>'101','desc'=>'Không tìm thấy'],200);
                if(!empty($m[2])){$this->links[$m[1]]['status']='CANCELLED';$l=$this->links[$m[1]];}
                return Http::response($sign(['id'=>'pl'.$m[1],'orderCode'=>(int)$m[1],'amount'=>$l['amount'],'amountPaid'=>$l['amountPaid'],'amountRemaining'=>$l['amount']-$l['amountPaid'],
                    'status'=>$l['status'],'createdAt'=>'2026-12-13T10:00:00+07:00','transactions'=>$l['amountPaid']>0?[['reference'=>'FT'.$m[1],'amount'=>$l['amountPaid'],'accountNumber'=>'0123456789',
                    'description'=>'AG','transactionDateTime'=>'2026-12-13 10:01:00','virtualAccountName'=>null,'virtualAccountNumber'=>null,'counterAccountBankId'=>null,
                    'counterAccountBankName'=>null,'counterAccountName'=>null,'counterAccountNumber'=>null]]:[],'cancellationReason'=>null,'canceledAt'=>null]));
            }
            return Http::response(['code'=>'99','desc'=>'unexpected'],404);
        }]);
    }

    private function pay(string $orderCode,int $amount,string $status='PAID'): void { $this->links[$orderCode]['amountPaid']=$amount;$this->links[$orderCode]['status']=$status; }

    private function make(): int
    {
        return $this->postJson('http://localhost/api/bookings',['hotel_id'=>1,'room_type_id'=>1,'quantity'=>1,'num_guests'=>2,'check_in'=>now()->addDays(20)->toDateString(),
            'check_out'=>now()->addDays(22)->toDateString(),'request_key'=>bin2hex(random_bytes(12))])->assertCreated()->json('booking_id');
    }

    private function webhook(string $orderCode,int $amount,bool $valid=true)
    {
        $data=['orderCode'=>(int)$orderCode,'amount'=>$amount,'description'=>'AG','accountNumber'=>'0123456789','reference'=>'FT'.$orderCode,
            'transactionDateTime'=>'2026-12-13 10:01:00','currency'=>'VND','paymentLinkId'=>'pl'.$orderCode,'code'=>'00','desc'=>'success',
            'counterAccountBankId'=>null,'counterAccountBankName'=>null,'counterAccountName'=>null,'counterAccountNumber'=>null,'virtualAccountName'=>null,'virtualAccountNumber'=>null];
        $signature=$valid?(new PayOSClient)->objectSignature($data):(new PayOSClient)->objectSignature(['orderCode'=>1]);
        return $this->postJson('http://localhost/api/payos/webhook',['code'=>'00','desc'=>'success','success'=>true,'data'=>$data,'signature'=>$signature]);
    }

    public function test_disabled_by_default_keeps_existing_transfer_screen_and_sends_nothing(): void
    {
        $id=$this->make();
        $this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertStatus(503);
        $this->postJson('http://localhost/api/payos/webhook',['data'=>['orderCode'=>1],'signature'=>'x'])->assertStatus(503);
        $this->get('http://localhost/payments/bookings/'.$id)->assertOk()->assertSee('98833066778899')->assertSee('mb-transfer-qr.png',false)->assertSee('"payosEnabled":false',false)->assertSee('vendor/qrcode-generator/qrcode.js',false)->assertDontSee('Mở trang thanh toán payOS')->assertDontSee('pay.payos.vn',false);
        $this->artisan('payos:sync-pending')->assertSuccessful();
        Http::assertNothingSent();$this->assertSame('pending',$this->db->table('booking')->where('id',$id)->value('status'));
    }

    private function admin(): void
    {
        $u=Customer::findOrFail(1);$u->withAccessToken(new PersonalAccessToken(['name'=>'admin_token','abilities'=>['admin']]));$this->actingAs($u,'admin');
    }

    public function test_admin_payment_page_is_read_only_by_default_and_can_ask_payos_again(): void
    {
        $this->enable();$id=$this->make();
        $link=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertOk()->json();
        $this->admin();
        // Công cụ giả lập tắt: server từ chối, trang không có nút "Thông báo thành công".
        config(['booking-demo.admin_simulate'=>false]);
        $paymentId=$this->db->table('payment')->where('booking_id',$id)->value('id');
        $this->postJson('http://localhost/api/admin/demo/bookings/'.$id.'/simulate',['action'=>'success','payment_id'=>$paymentId])->assertForbidden();
        $this->assertSame('pending',$this->db->table('booking')->where('id',$id)->value('status'));
        $page=$this->get('http://localhost/demo/admin/payments/'.$id)->assertOk()->assertSee('Chi tiết thanh toán')->assertSee('Kiểm tra lại với payOS')->assertDontSee('data-demo-action="success"',false)->assertDontSee('Thông báo thành công');
        $this->getJson('http://localhost/api/admin/demo/bookings/'.$id.'/payos')->assertOk()->assertJsonPath('links.0.order_code',$link['order_code'])->assertJsonPath('open_reconciliation',0);
        // Webhook bị lỡ: tiền đã về phía payOS, Admin bấm kiểm tra lại → đơn được xác nhận qua đường an toàn thông thường.
        $this->pay($link['order_code'],1600000);
        $this->postJson('http://localhost/api/admin/demo/bookings/'.$id.'/payos-sync')->assertOk()->assertJsonPath('links.0.status','PAID')->assertJsonPath('links.0.amount_paid',1600000);
        $this->assertSame('confirmed',$this->db->table('booking')->where('id',$id)->value('status'));
        // Bật cờ test: công cụ giả lập hiện lại.
        config(['booking-demo.admin_simulate'=>true]);
        $this->get('http://localhost/demo/admin/payments/'.$id)->assertOk()->assertSee('data-demo-action="success"',false);
    }

    public function test_link_is_signed_reused_and_expires_with_the_room_hold(): void
    {
        $this->enable();$id=$this->make();
        $first=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertOk()->assertJsonPath('amount',1600000)->assertJsonPath('description','Thanh toan tien phong')->json();
        $this->assertSame(['970422','0123456789','ANGEL TEST'],[$first['bank_bin'],$first['account_number'],$first['account_name']],'who receives the money is shown next to the QR');
        $this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertOk()->assertJsonPath('order_code',$first['order_code']);
        Http::assertSentCount(1);
        Http::assertSent(function(HttpRequest $r)use($id){
            $b=$r->data();$client=new PayOSClient;
            return $r->hasHeader('x-client-id','cid-test')&&$r->hasHeader('x-api-key','key-test')&&$b['amount']===1600000
                &&$b['returnUrl']==='http://localhost/payments/bookings/'.$id.'?payos=return'&&$b['signature']===$client->paymentRequestSignature($b)
                &&$b['expiredAt']===(int)$this->db->table('booking_demo')->where('booking_id',$id)->value('expires_at_epoch');
        });
        $this->get('http://localhost/payments/bookings/'.$id)->assertOk()->assertSee('"payosEnabled":true',false)->assertSee('id="ck-continue"',false)->assertSee('Tiếp tục')->assertSee('Vâng, tôi đã trả tiền')->assertDontSee('Mở trang thanh toán payOS')->assertDontSee('data-nav="payments"',false)->assertSee('vendor/qrcode-generator/qrcode.js',false);
        $this->actor(3);$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertNotFound();$this->getJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertNotFound();
    }

    public function test_paid_status_confirms_booking_once_with_invoice(): void
    {
        $this->enable();$id=$this->make();$order=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->json('order_code');
        $this->getJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertOk()->assertJsonPath('link.status','PENDING');
        $this->assertSame('pending',$this->db->table('booking')->where('id',$id)->value('status'));
        $this->pay($order,1600000);$this->db->table('payos_payment_link')->update(['last_synced_at'=>null]); // past the 3-second throttle
        $this->getJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertOk()->assertJsonPath('link.status','PAID')->assertJsonPath('booking_status','confirmed');
        $this->assertSame('confirmed',$this->db->table('booking')->where('id',$id)->value('status'));
        $this->assertSame('success',$this->db->table('payment')->where('booking_id',$id)->value('payment_status'));
        $this->assertSame(1,$this->db->table('invoice')->where('booking_id',$id)->count());
        $this->assertSame('payos',$this->db->table('booking_demo_event')->where('booking_id',$id)->where('outcome','success')->value('actor_kind'));
        $this->assertSame('payos',json_decode($this->db->table('customer_notifications')->value('data'),true)['payment_mode']);
        // Webhook + scheduler repeats are idempotent.
        $this->webhook($order,1600000)->assertOk()->assertJsonPath('success',true);
        $this->artisan('payos:sync-pending')->assertSuccessful();
        $this->assertSame(1,$this->db->table('booking_demo_event')->where('booking_id',$id)->where('outcome','success')->count());
        $this->assertSame(1,$this->db->table('booking_demo_payment_notice')->count());
        $this->assertSame(1,$this->db->table('invoice')->where('booking_id',$id)->count());
    }

    private function mailTransport(): \Illuminate\Mail\Transport\ArrayTransport
    {
        $directory=storage_path('app/private/confirmation-mail-tests');
        if(!is_dir($directory))mkdir($directory,0700,true);
        config(['booking-demo.confirmation_mail_enabled'=>true,'booking-demo.confirmation_mail_path'=>$directory.'/'.bin2hex(random_bytes(6)),
            'mail.default'=>'array','mail.from.address'=>'angel@example.test','mail.from.name'=>'Angel']);
        Mail::swap(new \Illuminate\Mail\MailManager(app()));
        return Mail::mailer('array')->getSymfonyTransport();
    }

    public function test_status_poll_confirms_fast_and_the_email_goes_out_in_its_own_step_exactly_once(): void
    {
        $transport=$this->mailTransport();
        $this->enable();$id=$this->make();$order=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->json('order_code');
        $this->pay($order,1600000);$this->db->table('payos_payment_link')->update(['last_synced_at'=>null]);
        $this->getJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertOk()->assertJsonPath('booking_status','confirmed')
            ->assertJsonPath('email.status','not_sent')->assertJsonPath('email.to',fn($to)=>str_ends_with($to,'@example.test')&&str_contains($to,'*'));
        $this->assertCount(0,$transport->messages(),'a customer waiting on the poll must not also wait for PDF + SMTP');
        $this->postJson('http://localhost/api/demo/bookings/'.$id.'/confirmation-email')->assertOk()->assertJsonPath('status','sent');
        $this->assertCount(1,$transport->messages());
        $message=$transport->messages()->first()->getOriginalMessage();
        $this->assertSame('customer@example.test',$message->getTo()[0]->getAddress());
        $this->assertNotEmpty($message->getAttachments(),'the invoice PDF is attached');
        $this->postJson('http://localhost/api/demo/bookings/'.$id.'/confirmation-email')->assertOk()->assertJsonPath('status','sent');
        $this->webhook($order,1600000)->assertOk();$this->artisan('payos:sync-pending')->assertSuccessful();
        $this->assertCount(1,$transport->messages(),'repeats from the page, webhook or scheduler never send it twice');
        $this->getJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertOk()->assertJsonPath('email.status','sent');
    }

    public function test_webhook_confirmation_sends_the_email_straight_away(): void
    {
        $transport=$this->mailTransport();
        $this->enable();$id=$this->make();$order=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->json('order_code');
        $this->pay($order,1600000);
        $this->webhook($order,1600000)->assertOk();
        $this->assertSame('confirmed',$this->db->table('booking')->where('id',$id)->value('status'));
        $this->assertCount(1,$transport->messages(),'nobody is waiting on a webhook, so it can send inline');
    }

    public function test_scheduler_sends_the_email_for_paid_orders_that_never_got_one(): void
    {
        $transport=$this->mailTransport();
        $this->enable();$id=$this->make();$order=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->json('order_code');
        $this->pay($order,1600000);$this->db->table('payos_payment_link')->update(['last_synced_at'=>null]);
        $this->getJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertOk(); // customer closes the tab right here
        $this->assertCount(0,$transport->messages());
        $this->artisan('payos:sync-pending')->expectsOutputToContain('Email xác nhận: thử gửi 1 đơn, gửi được 1')->assertSuccessful();
        $this->assertCount(1,$transport->messages());
        $this->artisan('payos:sync-pending')->assertSuccessful();$this->assertCount(1,$transport->messages());
    }

    public function test_return_address_follows_the_address_the_customer_is_using(): void
    {
        $this->enable();$id=$this->make();
        $this->postJson('http://127.0.0.1:8000/api/demo/bookings/'.$id.'/payos')->assertOk();
        Http::assertSent(fn(HttpRequest $r)=>str_starts_with((string)($r->data()['returnUrl']??''),'http://127.0.0.1:8000/payments/bookings/'.$id.'?payos=return')
            &&str_starts_with((string)($r->data()['cancelUrl']??''),'http://127.0.0.1:8000/payments/bookings/'.$id.'?payos=cancel'));
    }

    public function test_server_timing_header_is_added_in_local_only(): void
    {
        $this->getJson('http://localhost/api/demo/bookings/1')->assertHeaderMissing('Server-Timing');
        $this->app['env']='local';
        $header=$this->getJson('http://localhost/api/demo/bookings/1')->headers->get('Server-Timing');
        $this->assertMatchesRegularExpression('~^app;dur=\d+, db;dur=\d+;desc="\d+ queries"$~',(string)$header);
    }

    public function test_mail_status_command_explains_the_setup_and_the_booking_state(): void
    {
        $this->mailTransport();
        $this->enable();$id=$this->make();
        $this->artisan('booking:mail-status',['booking'=>$id])->expectsOutputToContain('Gửi email xác nhận: BẬT')
            ->expectsOutputToContain('Mailer (MAIL_MAILER): array')->expectsOutputToContain('Nhật ký gửi: not_sent')->assertSuccessful();
        $order=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->json('order_code');
        $this->pay($order,1600000);$this->db->table('payos_payment_link')->update(['last_synced_at'=>null]);
        $this->getJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertOk();
        $this->artisan('booking:mail-status',['booking'=>$id,'--send'=>true])->expectsOutputToContain('Kết quả gửi: sent')->assertSuccessful();
        $this->artisan('booking:mail-status',['booking'=>$id])->expectsOutputToContain('Nhật ký gửi: sent')->assertSuccessful();
    }

    public function test_signed_webhook_confirms_and_forged_webhook_changes_nothing(): void
    {
        $this->enable();$id=$this->make();$order=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->json('order_code');
        $this->pay($order,1600000);
        $this->webhook($order,1600000,false)->assertStatus(400);
        $this->assertSame('pending',$this->db->table('booking')->where('id',$id)->value('status'));
        $this->webhook('123',1000)->assertOk(); // payOS URL-confirmation test payload: acknowledged, ignored
        $this->webhook($order,1600000)->assertOk();
        $this->assertSame('confirmed',$this->db->table('booking')->where('id',$id)->value('status'));
    }

    public function test_payos_response_with_wrong_signature_is_never_trusted(): void
    {
        $this->enable();$id=$this->make();$order=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->json('order_code');
        $this->pay($order,1600000);$this->badSignature=true;
        $this->getJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertOk()->assertJsonPath('link.status','PENDING');
        $this->assertSame('pending',$this->db->table('booking')->where('id',$id)->value('status'));
        $this->assertSame(0,$this->db->table('invoice')->count());
    }

    public function test_underpaid_goes_to_reconciliation_and_full_payment_still_confirms(): void
    {
        $this->enable();$id=$this->make();$order=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->json('order_code');
        $this->pay($order,600000,'UNDERPAID');$this->artisan('payos:sync-pending')->assertSuccessful();
        $this->assertSame('pending',$this->db->table('booking')->where('id',$id)->value('status'));
        $this->assertSame('amount_mismatch',$this->db->table('booking_demo_reconciliation')->where('booking_id',$id)->value('reason'));
        $this->pay($order,1600000);$this->artisan('payos:sync-pending')->assertSuccessful();
        $this->assertSame('confirmed',$this->db->table('booking')->where('id',$id)->value('status'));
    }

    public function test_customer_cancel_closes_the_open_payos_link(): void
    {
        $this->enable();$id=$this->make();$order=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->json('order_code');
        $this->postJson('http://localhost/api/bookings/'.$id.'/cancel')->assertOk();
        $this->assertSame('CANCELLED',$this->links[$order]['status']);
        $this->assertSame('CANCELLED',$this->db->table('payos_payment_link')->where('order_code',$order)->value('status'));
        $this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertStatus(409);
    }

    public function test_tiny_amount_is_sent_to_payos_instead_of_being_refused_locally(): void
    {
        // A 1 ₫/night test price (2 ₫ for the stay) must reach payOS: the minimum is payOS's rule, not ours.
        $this->db->table('hotel_room_type')->where('hotel_id',1)->where('room_type_id',1)->update(['base_price'=>'1.00']);
        $this->enable();$id=$this->make();
        $this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertOk()->assertJsonPath('amount',2);
        Http::assertSent(fn(HttpRequest $r)=>($r->data()['amount']??null)===2);
    }

    public function test_payos_refusal_reason_is_returned_for_the_page_to_show(): void
    {
        config(['services.payos.enabled'=>true]);
        Http::fake(['api-merchant.payos.vn/*'=>Http::response(['code'=>'20','desc'=>'Số tiền thanh toán quá nhỏ'],200)]);
        $id=$this->make();
        $response=$this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertStatus(502)
            ->assertJsonPath('message','Chưa tạo được mã thanh toán payOS. Vui lòng thử lại sau ít phút.');
        $this->assertStringContainsString('Số tiền thanh toán quá nhỏ',(string)$response->json('detail'));
        $this->assertSame(0,$this->db->table('payos_payment_link')->count());
        $this->assertSame('pending',$this->db->table('booking')->where('id',$id)->value('status'));
    }

    public function test_fractional_amount_is_refused_before_calling_payos(): void
    {
        $this->db->table('hotel_room_type')->where('hotel_id',1)->where('room_type_id',1)->update(['base_price'=>'800000.25']);
        $this->enable();$id=$this->make();
        $this->postJson('http://localhost/api/demo/bookings/'.$id.'/payos')->assertStatus(422);
        Http::assertNothingSent();
    }
}
