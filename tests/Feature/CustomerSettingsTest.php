<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\HotelRoomTypeFixture;
use Tests\TestCase;

class CustomerSettingsTest extends TestCase
{
    private $db;

    protected function setUp(): void
    {
        parent::setUp();$this->db=HotelRoomTypeFixture::initialize();HotelRoomTypeFixture::migrate();
        (require base_path('database/migrations/2026_12_13_000006_create_customer_settings.php'))->up();
        $this->db->table('customer')->where('id',2)->update(['password_hash'=>Hash::make('Mat-khau-dung-1')]);
        $this->db->table('customer')->insert(['id'=>3,'name'=>'Other customer','email'=>'other@example.test','role'=>'user']);
        config(['app.url'=>'http://localhost']);$this->withoutVite();
    }

    private function actor(int $id=2,string $token='customer_token'): void
    {
        $u=Customer::findOrFail($id);$u->withAccessToken(new PersonalAccessToken(['name'=>$token,'abilities'=>$token==='admin_token'?['admin']:['*']]));$this->actingAs($u,'sanctum');
    }

    public function test_requires_login_and_returns_defaults_for_a_new_account(): void
    {
        $this->getJson('http://localhost/api/me/settings')->assertUnauthorized();
        $this->actor();
        $this->getJson('http://localhost/api/me/settings')->assertOk()->assertJsonPath('data.motion','system')->assertJsonPath('data.language','vi')
            ->assertJsonPath('data.notifications.trip_reminders',true)->assertJsonPath('data.notifications.offers',false)->assertJsonPath('data.defaults.guests',2)->assertJsonPath('deletion_request',null);
    }

    public function test_partial_updates_merge_and_are_private_to_each_account(): void
    {
        $this->actor();
        $this->putJson('http://localhost/api/me/settings',['language'=>'en','notifications'=>['offers'=>true],'defaults'=>['guests'=>4,'food_restrictions'=>[' chay ','chay','không hải sản']]])->assertOk()
            ->assertJsonPath('data.language','en')->assertJsonPath('data.notifications.offers',true)->assertJsonPath('data.notifications.trip_reminders',true)
            ->assertJsonPath('data.defaults.guests',4)->assertJsonPath('data.defaults.pace','moderate')->assertJsonPath('data.defaults.food_restrictions',['chay','không hải sản']);
        $this->putJson('http://localhost/api/me/settings',['motion'=>'reduced'])->assertOk()->assertJsonPath('data.language','en')->assertJsonPath('data.motion','reduced');
        $this->actor(3);
        $this->getJson('http://localhost/api/me/settings')->assertOk()->assertJsonPath('data.language','vi')->assertJsonPath('data.motion','system');
    }

    public function test_invalid_values_unknown_keys_and_admin_tokens_are_refused(): void
    {
        $this->actor();
        foreach ([['language'=>'fr'],['motion'=>'x'],['notifications'=>['transactional'=>false]],['defaults'=>['guests'=>9]],['defaults'=>['pace'=>'fast']],['defaults'=>['food_restrictions'=>array_fill(0,11,'abc')]]] as $bad) {
            $this->putJson('http://localhost/api/me/settings',$bad)->assertStatus(422);
        }
        $this->assertSame(0,$this->db->table('customer_setting')->count());
        $this->db->table('customer')->where('id',3)->update(['role'=>'admin']);
        $this->actor(3,'admin_token');
        $this->getJson('http://localhost/api/me/settings')->assertForbidden();
    }

    public function test_export_contains_only_own_data_and_no_secrets(): void
    {
        $this->db->table('booking')->insert(['customer_id'=>3,'hotel_id'=>1,'check_in'=>'2031-01-01','check_out'=>'2031-01-03','num_guests'=>2,'total_price'=>'1.00','status'=>'confirmed']);
        $this->actor();
        $r=$this->getJson('http://localhost/api/me/export')->assertOk()->assertHeader('Content-Disposition','attachment; filename="angel-du-lieu-cua-toi.json"');
        $json=$r->getContent();
        $this->assertSame(2,$r->json('profile.id'));$this->assertSame([],$r->json('bookings'));
        foreach (['password','token','Mat-khau'] as $secret) $this->assertStringNotContainsStringIgnoringCase($secret,$json);
    }

    public function test_revoking_other_sessions_needs_the_password_and_keeps_the_current_one(): void
    {
        $customer=Customer::findOrFail(2);
        $keep=$customer->createToken('customer_password_token',['customer']);$other=$customer->createToken('customer_password_token',['customer']);
        $this->withToken($keep->plainTextToken);
        $this->postJson('http://localhost/api/me/sessions/revoke-others',['password'=>'sai'])->assertStatus(422);
        $this->assertSame(2,$this->db->table('personal_access_tokens')->where('tokenable_id',2)->count());
        $this->postJson('http://localhost/api/me/sessions/revoke-others',['password'=>'Mat-khau-dung-1'])->assertOk()->assertJsonPath('revoked',1);
        $this->assertSame([$keep->accessToken->id],$this->db->table('personal_access_tokens')->where('tokenable_id',2)->pluck('id')->map(fn($v)=>(int)$v)->all());
    }

    public function test_deletion_is_a_request_that_can_be_cancelled_and_never_deletes_anything(): void
    {
        $this->actor();
        $this->postJson('http://localhost/api/me/deletion-request',['password'=>'sai'])->assertStatus(422);
        $this->postJson('http://localhost/api/me/deletion-request',['password'=>'Mat-khau-dung-1'])->assertCreated()->assertJsonPath('deletion_request.status','pending');
        $this->postJson('http://localhost/api/me/deletion-request',['password'=>'Mat-khau-dung-1'])->assertCreated();
        $this->assertSame(1,$this->db->table('account_deletion_request')->where('customer_id',2)->count());   // không tạo trùng
        $this->getJson('http://localhost/api/me/settings')->assertJsonPath('deletion_request.status','pending');
        $this->deleteJson('http://localhost/api/me/deletion-request')->assertOk()->assertJsonPath('deletion_request',null);
        $this->assertNotNull($this->db->table('customer')->where('id',2)->first());
        $this->getJson('http://localhost/api/me/settings')->assertJsonPath('deletion_request',null);
    }
}
