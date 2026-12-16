<?php

namespace Tests\Feature;

use App\Models\Customer;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\HotelRoomTypeFixture;
use Tests\TestCase;

class CarRentalTest extends TestCase
{
    private $db;
    private int $loc;
    private int $car;

    protected function setUp(): void
    {
        parent::setUp();$this->db=HotelRoomTypeFixture::initialize();HotelRoomTypeFixture::migrate();
        (require base_path('database/migrations/2026_12_13_000007_create_car_rental_tables.php'))->up();
        (require base_path('database/migrations/2026_12_13_000008_create_car_payment_link.php'))->up();
        (require base_path('database/migrations/2026_12_15_000001_car_rental_extras_pricing_docs_reviews.php'))->up();
        $this->db->table('car_price_rule')->update(['active'=>0]);   // các test giá cơ bản không phụ thuộc ngày trong tuần/lễ
        $this->db->table('customer')->insert(['id'=>3,'name'=>'Other customer','email'=>'other@example.test','role'=>'user']);
        $this->db->table('customer')->insert(['id'=>9,'name'=>'Admin','email'=>'admin@example.test','role'=>'admin']);
        $this->loc=(int)$this->db->table('location')->value('id');
        $this->car=$this->vehicle(['name'=>'Toyota Vios']);
        config(['app.url'=>'http://localhost']);$this->withoutVite();
    }

    private function vehicle(array $x=[]): int
    {
        return (int)$this->db->table('car_vehicle')->insertGetId(array_replace(['location_id'=>$this->loc,'name'=>'Xe','category'=>'sedan','seats'=>5,'price_per_day'=>600000,'driver_price_per_day'=>400000,'deposit'=>2000000,'quantity'=>1,'status'=>'active'],$x));
    }

    private function actor(int $id=2,string $token='customer_token'): void
    {
        $u=Customer::findOrFail($id);$u->withAccessToken(new PersonalAccessToken(['name'=>$token,'abilities'=>$token==='admin_token'?['admin']:['*']]));$this->actingAs($u,$token==='admin_token'?'admin':'sanctum');
    }

    private function when(int $days=3,int $length=2,string $time='09:00'): array
    {
        $a=now('Asia/Ho_Chi_Minh')->addDays($days)->format('Y-m-d');$b=now('Asia/Ho_Chi_Minh')->addDays($days+$length)->format('Y-m-d');
        return ['pickup_at'=>"$a $time",'dropoff_at'=>"$b $time"];
    }

    private function order(array $x=[]): array
    {
        return array_replace(['vehicle_id'=>$this->car,'journey_type'=>'self-drive','pickup_location'=>'Sân bay','contact_name'=>'Nguyễn An','contact_phone'=>'0912345678',...$this->when()],$x);
    }

    public function test_search_quotes_by_day_and_filters_by_seats_and_driver_option(): void
    {
        $this->vehicle(['name'=>'Fortuner','category'=>'suv','seats'=>7,'price_per_day'=>1500000,'driver_price_per_day'=>null]);
        $q=['location_id'=>$this->loc,...$this->when(3,2)];
        $r=$this->getJson('http://localhost/api/cars/search?'.http_build_query($q))->assertOk()->assertJsonCount(2,'data')->assertJsonPath('period.days',2);
        $this->assertSame(['Toyota Vios','Fortuner'],array_column($r->json('data'),'name'));          // rẻ trước
        $this->assertSame(1200000,$r->json('data.0.quote.total_price'));$this->assertSame(1,$r->json('data.0.available'));
        $this->getJson('http://localhost/api/cars/search?'.http_build_query([...$q,'seats'=>7]))->assertJsonCount(1,'data');
        $d=$this->getJson('http://localhost/api/cars/search?'.http_build_query([...$q,'journey_type'=>'with-driver']))->assertOk()->assertJsonCount(1,'data'); // Fortuner không có tài xế
        $this->assertSame(2*(600000+400000),$d->json('data.0.quote.total_price'));$this->assertSame(0,$d->json('data.0.quote.deposit'));
    }

    public function test_period_rules_a_started_day_counts_and_bad_ranges_are_refused(): void
    {
        $base=['location_id'=>$this->loc];
        $p=$this->when(3,1);$p['dropoff_at']=substr($p['dropoff_at'],0,10).' 10:00';          // 25 giờ → 2 ngày
        $this->getJson('http://localhost/api/cars/search?'.http_build_query([...$base,...$p]))->assertJsonPath('period.days',2);
        $this->getJson('http://localhost/api/cars/search?'.http_build_query([...$base,'pickup_at'=>'2020-01-01 09:00','dropoff_at'=>'2020-01-02 09:00']))->assertStatus(422);
        $this->getJson('http://localhost/api/cars/search?'.http_build_query([...$base,'pickup_at'=>$this->when(3,2)['dropoff_at'],'dropoff_at'=>$this->when(3,2)['pickup_at']]))->assertStatus(422);
        $this->getJson('http://localhost/api/cars/search?'.http_build_query([...$base,...$this->when(3,40)]))->assertStatus(422);
        $this->getJson('http://localhost/api/cars/search?'.http_build_query($this->when()))->assertStatus(422);   // thiếu thành phố
    }

    public function test_booking_holds_the_car_and_overlapping_orders_cannot_double_book(): void
    {
        $this->actor();
        $o=$this->postJson('http://localhost/api/cars/orders',$this->order())->assertCreated()->assertJsonPath('data.status','pending')->assertJsonPath('data.total_price',1200000)->json('data');
        $this->assertSame(1,$this->db->table('car_order')->count());
        $this->actor(3);
        $this->postJson('http://localhost/api/cars/orders',$this->order())->assertStatus(409);                                  // trùng lịch, chỉ có 1 xe
        $after=['pickup_at'=>$this->when(5,1)['pickup_at'],'dropoff_at'=>$this->when(5,1)['dropoff_at']];                       // sau khi xe trả
        $this->postJson('http://localhost/api/cars/orders',$this->order($after))->assertCreated();
        // Hết hạn giữ: xe trống lại.
        $this->db->table('car_order')->where('id',$o['id'])->update(['expires_at'=>now('Asia/Ho_Chi_Minh')->subMinute()->format('Y-m-d H:i:s')]);
        $this->postJson('http://localhost/api/cars/orders',$this->order())->assertCreated();
        $this->actor();$this->getJson('http://localhost/api/cars/orders/'.$o['id'])->assertOk()->assertJsonPath('data.status','expired');
    }

    public function test_orders_are_private_validated_and_limited(): void
    {
        $this->getJson('http://localhost/api/cars/orders')->assertUnauthorized();
        $this->actor();
        foreach ([['contact_phone'=>'abc'],['contact_name'=>''],['pickup_location'=>''],['journey_type'=>'khac'],['vehicle_id'=>9999]] as $bad) $this->postJson('http://localhost/api/cars/orders',$this->order($bad))->assertStatus(in_array(array_key_first($bad),['vehicle_id'],true)?404:422);
        $this->assertSame(0,$this->db->table('car_order')->count());
        $id=$this->postJson('http://localhost/api/cars/orders',$this->order())->assertCreated()->json('data.id');
        $this->actor(3);$this->getJson('http://localhost/api/cars/orders/'.$id)->assertNotFound();$this->postJson('http://localhost/api/cars/orders/'.$id.'/cancel')->assertNotFound();
        $this->assertSame([],$this->getJson('http://localhost/api/cars/orders')->json('data'));
        // Tối đa 3 đơn đang giữ.
        $this->actor();
        foreach ([10,12] as $d) $this->postJson('http://localhost/api/cars/orders',$this->order($this->when($d,1)))->assertCreated();   // cùng đơn đầu = 3 đơn đang giữ
        $this->postJson('http://localhost/api/cars/orders',$this->order($this->when(20,1)))->assertStatus(409);
        $this->postJson('http://localhost/api/cars/orders/'.$id.'/cancel')->assertOk()->assertJsonPath('data.status','cancelled');
        $this->postJson('http://localhost/api/cars/orders/'.$id.'/cancel')->assertStatus(409);
    }

    public function test_admin_manages_the_fleet_and_order_status(): void
    {
        $this->actor();$this->getJson('http://localhost/api/admin/cars')->assertStatus(401);
        $this->actor(9,'admin_token');
        $new=$this->postJson('http://localhost/api/admin/cars',['location_id'=>$this->loc,'name'=>'VinFast VF e34','category'=>'suv','seats'=>5,'price_per_day'=>900000,'fuel'=>'electric','quantity'=>2,'features'=>['Điện','Điều hòa']])->assertCreated()->assertJsonPath('data.fuel','electric')->json('data');
        $this->postJson('http://localhost/api/admin/cars',['name'=>'x'])->assertStatus(422);
        $this->putJson('http://localhost/api/admin/cars/'.$new['id'],['price_per_day'=>950000,'status'=>'inactive'])->assertOk()->assertJsonPath('data.price_per_day',950000);
        $this->actor();$oid=$this->postJson('http://localhost/api/cars/orders',$this->order())->assertCreated()->json('data.id');
        $this->actor(9,'admin_token');
        $this->getJson('http://localhost/api/admin/car-orders')->assertOk()->assertJsonPath('data.0.id',$oid)->assertJsonPath('data.0.vehicle_name','Toyota Vios');
        $this->patchJson('http://localhost/api/admin/car-orders/'.$oid.'/status',['action'=>'complete'])->assertStatus(409);           // chưa xác nhận thì chưa hoàn thành
        $this->patchJson('http://localhost/api/admin/car-orders/'.$oid.'/status',['action'=>'confirm'])->assertOk()->assertJsonPath('data.status','confirmed');
        $this->patchJson('http://localhost/api/admin/car-orders/'.$oid.'/status',['action'=>'complete'])->assertOk()->assertJsonPath('data.status','completed');
        $this->assertSame('inactive',$this->deleteJson('http://localhost/api/admin/cars/'.$this->car)->json('result'));   // có đơn: ngừng cho thuê, không xóa
        $this->assertSame('deleted',$this->deleteJson('http://localhost/api/admin/cars/'.$new['id'])->json('result'));
    }

    public function test_place_suggestions_use_google_when_keyed_and_fall_back_to_common_pickup_points(): void
    {
        $name=$this->db->table('location')->where('id',$this->loc)->value('name');
        config(['services.google_places.api_key'=>'','services.geoapify.api_key'=>'']);
        $r=$this->getJson('http://localhost/api/cars/places?location_id='.$this->loc)->assertOk()->assertJsonPath('provider','local');
        $this->assertStringContainsString($name,$r->json('suggestions.0.text'));
        $this->getJson('http://localhost/api/cars/places')->assertStatus(422);
        config(['services.google_places.api_key'=>'test-key','services.google_places.base_url'=>'https://places.googleapis.com/v1']);
        \Illuminate\Support\Facades\Http::fake(['places.googleapis.com/*'=>\Illuminate\Support\Facades\Http::response(['suggestions'=>[['placePrediction'=>['text'=>['text'=>'Sân bay Liên Khương, Đà Lạt'],'structuredFormat'=>['mainText'=>['text'=>'Sân bay Liên Khương'],'secondaryText'=>['text'=>'Đức Trọng, Lâm Đồng']]]]]])]);
        $this->getJson('http://localhost/api/cars/places?location_id='.$this->loc.'&q=san+bay')->assertOk()->assertJsonPath('provider','google')->assertJsonPath('suggestions.0.text','Sân bay Liên Khương, Đà Lạt')->assertJsonPath('suggestions.0.detail','Đức Trọng, Lâm Đồng');
        \Illuminate\Support\Facades\Http::assertSent(fn($req)=>$req->hasHeader('X-Goog-Api-Key','test-key')&&str_contains($req->url(),'places:autocomplete'));
        config(['services.google_places.base_url'=>'https://broken.googleapis.com/v1']);
        \Illuminate\Support\Facades\Http::fake(['broken.googleapis.com/*'=>\Illuminate\Support\Facades\Http::response([],500)]);
        config(['services.geoapify.api_key'=>'geo-key']);
        \Illuminate\Support\Facades\Http::fake(['api.geoapify.com/*'=>\Illuminate\Support\Facades\Http::response(['results'=>[['name'=>'Sân bay Liên Khương','formatted'=>'Sân bay Liên Khương, Đức Trọng, Lâm Đồng, Việt Nam']]])]);
        $this->getJson('http://localhost/api/cars/places?location_id='.$this->loc.'&q=khac')->assertOk()->assertJsonPath('provider','geoapify')->assertJsonPath('suggestions.0.text','Sân bay Liên Khương, Đức Trọng, Lâm Đồng, Việt Nam');
        config(['services.geoapify.api_key'=>'']);
        $this->getJson('http://localhost/api/cars/places?location_id='.$this->loc.'&q=khac2')->assertOk()->assertJsonPath('provider','local');
    }

    public function test_resubmitting_the_same_booking_reuses_the_hold_and_cancelling_a_paid_order_flags_a_refund(): void
    {
        $this->actor(2);
        $a=$this->postJson('http://localhost/api/cars/orders',$this->order())->assertCreated()->json('data.id');
        $b=$this->postJson('http://localhost/api/cars/orders',$this->order(['contact_name'=>'Tên khác']))->assertCreated()->json('data');
        $this->assertSame($a,$b['id']);$this->assertSame('Tên khác',$b['contact_name']);$this->assertSame(1,$this->db->table('car_order')->count());
        $this->db->table('car_order')->where('id',$a)->update(['status'=>'confirmed','paid_at'=>now(),'expires_at'=>null]);
        $r=$this->postJson('http://localhost/api/cars/orders/'.$a.'/cancel')->assertOk()->json('data');
        $this->assertSame('cancelled',$r['status']);$this->assertStringContainsString('hoàn tiền',(string)$r['payment_issue']);
    }

    public function test_admin_manual_confirmation_sends_the_confirmation_mail(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $this->actor(2);$id=$this->postJson('http://localhost/api/cars/orders',$this->order(['contact_email'=>'khach@example.test']))->assertCreated()->json('data.id');
        $this->actor(9,'admin_token');
        $this->patchJson('http://localhost/api/admin/car-orders/'.$id.'/status',['action'=>'confirm'])->assertOk();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\CarOrderConfirmed::class,fn($m)=>$m->hasTo('khach@example.test'));
    }

    public function test_weekend_and_peak_surcharges_and_extras_are_priced_and_stored(): void
    {
        $this->actor(2);
        // 3 ngày bắt đầu từ một thứ Sáu trong tương lai: T6 (không phụ thu) + T7 + CN (+10% mỗi ngày). Tắt các quy tắc cao điểm cho ổn định.
        $this->db->table('car_price_rule')->where('kind','weekend')->update(['active'=>1]);
        $d=now('Asia/Ho_Chi_Minh')->addDays(10);while($d->dayOfWeekIso!==5)$d=$d->addDay();
        $when=['pickup_at'=>$d->format('Y-m-d').' 09:00','dropoff_at'=>$d->addDays(3)->format('Y-m-d').' 09:00'];
        $q=$this->getJson('http://localhost/api/cars/search?location_id='.$this->loc.'&'.http_build_query($when))->assertOk()->json('data.0.quote');
        $this->assertSame(3,$q['days']);$this->assertSame(2*60000,$q['surcharge']);$this->assertSame(3*600000+120000,$q['total_price']);
        $r=$this->postJson('http://localhost/api/cars/orders',$this->order($when+['extras'=>['child_seat'=>2,'delivery'=>1]]))->assertCreated()->json('data');
        $this->assertSame(2*30000*3+100000,$r['extras_total']);$this->assertSame(1800000+120000+280000,$r['total_price']);$this->assertCount(2,$r['extras']);
        $this->postJson('http://localhost/api/cars/orders',$this->order($when+['extras'=>['child_seat'=>9]]))->assertStatus(422);
        $this->postJson('http://localhost/api/cars/orders',$this->order($when+['extras'=>['nope'=>1]]))->assertStatus(422);
    }

    public function test_sold_out_cars_suggest_the_next_free_pickup_and_filters_work(): void
    {
        $this->actor(2);
        $this->db->table('car_vehicle')->where('id',$this->car)->update(['quantity'=>1,'transmission'=>'automatic','fuel'=>'petrol']);
        $this->vehicle(['name'=>'Xe điện','fuel'=>'electric','transmission'=>'automatic','price_per_day'=>900000]);
        $w=$this->when(3,2);$this->postJson('http://localhost/api/cars/orders',$this->order($w))->assertCreated();
        $rows=$this->getJson('http://localhost/api/cars/search?location_id='.$this->loc.'&'.http_build_query($w))->assertOk()->json('data');
        $sold=collect($rows)->firstWhere('id',$this->car);$this->assertSame(0,$sold['available']);$this->assertNotNull($sold['next_free_pickup']);
        $this->assertGreaterThan($w['pickup_at'],$sold['next_free_pickup']);
        $ev=$this->getJson('http://localhost/api/cars/search?location_id='.$this->loc.'&fuel=electric&'.http_build_query($w))->assertOk()->json('data');
        $this->assertCount(1,$ev);$this->assertSame('Xe điện',$ev[0]['name']);
        $this->getJson('http://localhost/api/cars/search?location_id='.$this->loc.'&max_price=700000&'.http_build_query($w))->assertOk()->assertJsonCount(1,'data');
    }

    public function test_documents_are_private_validated_and_reviewed_by_admin_and_reviews_need_a_completed_order(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->actor(2);$id=$this->postJson('http://localhost/api/cars/orders',$this->order())->assertCreated()->json('data.id');
        $up=fn($kind,$f)=>$this->post('http://localhost/api/cars/orders/'.$id.'/documents',['kind'=>$kind,'file'=>$f],['Accept'=>'application/json']);
        $up('license',\Illuminate\Http\UploadedFile::fake()->create('gplx.jpg',200,'image/jpeg'))->assertCreated();
        $up('license',\Illuminate\Http\UploadedFile::fake()->create('virus.exe',10,'application/x-msdownload'))->assertStatus(422);
        $up('license',\Illuminate\Http\UploadedFile::fake()->create('big.jpg',6000,'image/jpeg'))->assertStatus(422);
        $doc=$this->getJson('http://localhost/api/cars/orders/'.$id)->json('data.documents.0');$this->assertSame('pending',$doc['status']);
        $this->get('http://localhost/api/cars/documents/'.$doc['id'].'/file')->assertOk();
        $this->actor(3);$this->get('http://localhost/api/cars/documents/'.$doc['id'].'/file')->assertNotFound();
        $this->actor(9,'admin_token');
        $this->patchJson('http://localhost/api/admin/car-documents/'.$doc['id'],['action'=>'reject','note'=>'Ảnh mờ'])->assertOk()->assertJsonPath('data.0.status','rejected');
        $this->actor(2);
        $this->postJson('http://localhost/api/cars/orders/'.$id.'/review',['rating'=>5])->assertStatus(409);
        $this->db->table('car_order')->where('id',$id)->update(['status'=>'completed']);
        $this->postJson('http://localhost/api/cars/orders/'.$id.'/review',['rating'=>0])->assertStatus(422);
        $this->postJson('http://localhost/api/cars/orders/'.$id.'/review',['rating'=>4,'comment'=>'Xe sạch'])->assertCreated();
        $this->postJson('http://localhost/api/cars/orders/'.$id.'/review',['rating'=>5])->assertStatus(409);
        $this->getJson('http://localhost/api/cars/vehicles/'.$this->car.'/reviews')->assertOk()->assertJsonPath('count',1)->assertJsonPath('avg',4);
    }

    public function test_admin_can_manage_extras_and_price_rules(): void
    {
        $this->actor(9,'admin_token');
        $e=$this->postJson('http://localhost/api/admin/car-extras',['code'=>'gps','name'=>'Định vị GPS','price'=>20000,'per'=>'day'])->assertCreated()->json('data');
        $this->putJson('http://localhost/api/admin/car-extras/'.$e['id'],['price'=>25000,'active'=>false])->assertOk();
        $this->postJson('http://localhost/api/admin/car-extras',['code'=>'gps','name'=>'Trùng','price'=>1])->assertStatus(422);
        $rule=$this->postJson('http://localhost/api/admin/car-rules',['name'=>'Lễ 30/4','kind'=>'range','percent'=>25,'starts_on'=>'2027-04-29','ends_on'=>'2027-05-03'])->assertCreated()->json('data');
        $this->postJson('http://localhost/api/admin/car-rules',['name'=>'Thiếu ngày','kind'=>'range','percent'=>10])->assertStatus(422);
        $this->deleteJson('http://localhost/api/admin/car-rules/'.$rule['id'])->assertOk();
        $p=$this->getJson('http://localhost/api/admin/car-pricing')->assertOk()->json('data');
        $this->assertGreaterThanOrEqual(5,count($p['extras']));$this->assertSame(0,(int)collect($p['extras'])->firstWhere('code','gps')['active']);
    }
}
