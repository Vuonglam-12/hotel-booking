<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Support\ItineraryFixture;

final class ItineraryDestinationCatalogTest extends TestCase
{
    private bool $forgiveHttp = false;

    public function createApplication() { return ItineraryFixture::application(); }

    protected function setUp(): void
    {
        parent::setUp();
        ItineraryFixture::schema();
        DB::beginTransaction();
        Http::preventStrayRequests();
        Sanctum::actingAs(Customer::findOrFail(41));
    }

    protected function tearDown(): void
    {
        if (!$this->forgiveHttp) Http::assertNothingSent();
        while (DB::transactionLevel() > 0) DB::rollBack();
        parent::tearDown();
    }

    private function add(string $name) { return $this->postJson('/api/v2/itineraries/destinations', ['destination' => $name], ['Idempotency-Key' => 'k'.bin2hex(random_bytes(4))]); }

    public function test_a_catalog_province_can_be_added_once_and_then_appears_in_the_list(): void
    {
        $before = DB::table('location')->count();
        $r = $this->add('  nha trang ')->assertOk()->assertJsonPath('data.name', 'Nha Trang')->assertJsonPath('data.created', true);
        $id = $r->json('data.id');
        $this->assertSame($before + 1, DB::table('location')->count());
        $this->assertSame(1, DB::table('itinerary_destination')->where('location_id', $id)->where('enabled', true)->count());
        $this->assertContains($id, array_column($this->getJson('/api/v2/itineraries/destinations')->assertOk()->json('data'), 'id'));
        // Gõ lại (hoặc dùng biệt danh) không tạo bản ghi thứ hai.
        $this->add('Nha Trang')->assertOk()->assertJsonPath('data.id', $id)->assertJsonPath('data.created', false);
        $this->add('Khánh Hòa')->assertOk()->assertJsonPath('data.id', $id)->assertJsonPath('data.created', false); // biệt danh trong danh mục
        $this->add('Atlantis')->assertStatus(422);
        $this->assertSame($before + 1, DB::table('location')->count());
    }

    public function test_free_text_outside_the_catalog_is_still_refused_and_creates_nothing(): void
    {
        $before = DB::table('location')->count();
        $this->add('Một nơi tự đặt tên')->assertStatus(422)->assertJsonValidationErrors('destination');
        $this->add('')->assertStatus(422);
        $this->assertSame($before, DB::table('location')->count());
    }

    public function test_existing_location_is_reused_with_aliases_and_admin_disabled_ones_stay_disabled(): void
    {
        $hcm = $this->add('Sài Gòn')->assertOk()->assertJsonPath('data.id', 901)->assertJsonPath('data.created', false);
        DB::table('itinerary_destination')->where('location_id', 901)->update(['enabled' => false]);
        $this->add('TP HCM')->assertStatus(422);
        $this->assertNotNull($hcm);
    }

    public function test_listing_suggests_only_catalog_names_that_are_not_available_yet(): void
    {
        $names = $this->getJson('/api/v2/itineraries/destinations')->assertOk()->json('suggestions');
        $this->assertContains('Huế', $names);
        $this->assertNotContains('Hồ Chí Minh', $names);
        $this->add('Huế')->assertOk();
        $this->assertNotContains('Huế', $this->getJson('/api/v2/itineraries/destinations')->json('suggestions'));
    }

    public function test_a_location_inserted_by_other_means_still_needs_to_be_enabled(): void
    {
        DB::table('location')->insert(['id' => 998, 'name' => 'Địa điểm chèn tay']);
        $this->assertNotContains(998, array_column($this->getJson('/api/v2/itineraries/destinations')->json('data'), 'id'));
    }

    public function test_check_command_reports_each_destination_without_exposing_keys_or_creating_unknown_ones(): void
    {
        config(['services.geoapify.api_key' => null]);
        $before = DB::table('location')->count();
        $code = \Illuminate\Support\Facades\Artisan::call('itinerary:check-destinations', ['names' => ['Sài Gòn', 'Atlantis']]);
        $out = \Illuminate\Support\Facades\Artisan::output();
        $this->assertSame(0, $code);
        $this->assertStringContainsString('Hồ Chí Minh: Chưa cấu hình khóa dịch vụ bản đồ. [geoapify_key_missing]', $out);
        $this->assertStringContainsString('Atlantis: không có trong danh mục du lịch', $out);
        $this->assertSame($before, DB::table('location')->count());
    }

    public function test_a_destination_without_verified_data_is_flagged_as_updating_with_a_friendly_message(): void
    {
        \Illuminate\Support\Facades\Cache::flush();
        $id = $this->add('Hội An')->assertOk()->json('data.id');
        $this->assertFalse(collect($this->getJson('/api/v2/itineraries/destinations')->json('data'))->firstWhere('id', $id)['updating']);
        \App\Services\Itinerary\DestinationService::markUpdating($id);   // như khi Geoapify không xác minh được ranh giới
        $row = collect($this->getJson('/api/v2/itineraries/destinations')->json('data'))->firstWhere('id', $id);
        $this->assertTrue($row['updating']);
        $this->assertStringContainsString('đang được cập nhật', \App\Services\Itinerary\DestinationService::updatingMessage($row['name']));
        \App\Services\Itinerary\DestinationService::clearUpdating($id);
        $this->assertFalse(collect($this->getJson('/api/v2/itineraries/destinations')->json('data'))->firstWhere('id', $id)['updating']);
    }

    public function test_explain_day_command_reports_missing_sources_instead_of_crashing(): void
    {
        config(['services.geoapify.api_key' => null]);
        $this->assertSame(1, \Illuminate\Support\Facades\Artisan::call('itinerary:explain-day', ['destination' => 'Sài Gòn']));
        $this->assertStringContainsString('[geoapify_key_missing]', \Illuminate\Support\Facades\Artisan::output());
    }

    public function test_curated_search_area_is_used_only_for_catalog_entries_with_a_radius_when_the_provider_has_no_single_city(): void
    {
        $this->forgiveHttp = true;
        config(['services.geoapify.api_key' => str_repeat('k', 32)]);
        Http::fake(['api.geoapify.com/*' => Http::response(['features' => []])]);
        $region = app(\App\Services\Itinerary\GeoapifyClient::class)->region(new \App\Models\Location(['id' => 9001, 'name' => 'Hội An']));
        $this->assertSame('curated_search_area', $region['evidence']['method']);
        $this->assertTrue(app(\App\Services\Itinerary\GeoapifyClient::class)->isSearchArea($region));
        [$w, $s, $e, $n] = $region['boundary']['bbox'];
        $this->assertTrue($w < 108.338 && 108.338 < $e && $s < 15.8801 && 15.8801 < $n && ($n - $s) * 111.32 < 14);
        try { app(\App\Services\Itinerary\GeoapifyClient::class)->region(new \App\Models\Location(['id' => 9002, 'name' => 'Nha Trang'])); $this->fail('Nha Trang has no curated radius'); }
        catch (\Illuminate\Http\Exceptions\HttpResponseException $ex) { $this->assertSame(422, $ex->getResponse()->getStatusCode()); }
    }
}
