<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Services\Flights\{AirlineBrand, FlightBooking, FlightCatalog, FlightSearch, FlightStore};
use Carbon\CarbonImmutable as Clock;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\Support\FlightCustomerDatabase;
use Tests\TestCase;

class FlightCustomerBookingTest extends TestCase
{
    private static ?string $database = null;

    public function createApplication(): Application
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        $create = self::$database === null;
        self::$database ??= 'hotel_flight_customer_test_'.bin2hex(random_bytes(6));
        FlightCustomerDatabase::connect(self::$database, $create);
        if ($create) FlightCustomerDatabase::createTables();
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Clock::setTestNow('2026-11-27 00:00:00 UTC');
        FlightCustomerDatabase::resetFixtures();
        Http::preventStrayRequests(); Mail::fake();
        Sanctum::actingAs(Customer::findOrFail(1));
    }

    protected function tearDown(): void
    {
        Clock::setTestNow();
        parent::tearDown();
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$database !== null) {
            $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
            $app->make(Kernel::class)->bootstrap();
            FlightCustomerDatabase::drop(self::$database);
            $app->flush();
        }
        parent::tearDownAfterClass();
    }

    private function guestCounts(): array { return ['adults' => 1, 'children' => 0, 'infants' => 0]; }
    private function adult(string $name = 'Fixture Adult', string $dob = '1990-01-01'): array { return ['name' => $name, 'dob' => $dob, 'kind' => 'adults']; }
    private function searchInput(): array
    {
        return $this->guestCounts() + ['origin_id' => 1, 'destination_id' => 2, 'departure' => '2026-12-01', 'journey_type' => 'one-way', 'cabin' => 'Phổ thông'];
    }
    private function payload(?array $passengers = null, array $keys = ['s_1']): array
    {
        $passengers ??= [$this->adult()];
        $groups = array_fill_keys(['adults', 'children', 'infants'], 0);
        foreach ($passengers as $passenger) $groups[$passenger['kind']]++;
        $quote = app(FlightSearch::class)->quote($keys, $groups);
        return $groups + ['request_id' => (string) Str::uuid(), 'quote_hash' => $quote['quote_hash'], 'quote_expires_at' => $quote['expires_at'],
            'itineraries' => $keys, 'journey_type' => count($keys) === 2 ? 'round-trip' : 'one-way', 'cabin' => 'Phổ thông',
            'passengers' => $passengers, 'contact_email' => 'fixture@example.test', 'contact_phone' => '0900000000'];
    }
    private function noBooking(): void
    {
        $this->assertDatabaseCount('flight_bookings', 0);
        $this->assertDatabaseCount('flight_booking_legs', 0);
        $this->assertDatabaseCount('flight_payments', 0);
        $this->assertSame(0, (int) DB::table('flight_segments')->sum('demo_reserved'));
    }
    private function addReturn(): void
    {
        $segment = (array) DB::table('flight_segments')->find(1);
        DB::table('flight_segments')->insert(array_replace($segment, ['id' => 2, 'flight_number' => 'VN124', 'origin_id' => 2, 'destination_id' => 1,
            'flight_date' => '2026-12-03', 'departure_date' => '2026-12-03', 'departure_at' => '2026-12-03 07:00:00', 'arrival_at' => '2026-12-03 09:00:00']));
    }

    public function test_quote_exposes_ten_minute_utc_expiry(): void
    {
        $this->postJson('/api/flights/quote', $this->searchInput() + ['itineraries' => ['s_1']])
            ->assertOk()->assertJsonPath('expires_at', '2026-11-27T00:10:00+00:00')->assertJsonPath('total', 500000);
    }

    public function test_config_controls_quote_ttl_and_expiry_is_signed(): void
    {
        config(['flights.quote_minutes' => 3]);
        $quote = app(FlightSearch::class)->quote(['s_1'], $this->guestCounts());
        $this->assertSame('2026-11-27T00:03:00+00:00', $quote['expires_at']);
        $other = app(FlightSearch::class)->quote(['s_1'], $this->guestCounts(), 'Phổ thông', '2026-11-27T00:04:00+00:00');
        $this->assertNotSame($quote['quote_hash'], $other['quote_hash']);
    }

    public function test_valid_quote_still_holds_after_clock_moves(): void
    {
        $payload = $this->payload();
        Clock::setTestNow('2026-11-27 00:01:00 UTC');
        $this->postJson('/api/flights/bookings', $payload)->assertOk()->assertJsonPath('booking.status', 'held');
        $this->assertDatabaseCount('flight_bookings', 1);
        $this->assertDatabaseHas('flight_segments', ['id' => 1, 'demo_reserved' => 1]);
    }

    public function test_quote_at_expiry_is_rejected_without_booking_or_inventory(): void
    {
        $payload = $this->payload();
        Clock::setTestNow($payload['quote_expires_at']);
        $this->postJson('/api/flights/bookings', $payload)->assertStatus(409)
            ->assertJsonPath('price_changed', true)->assertJsonPath('quote_expired', true)->assertJsonMissingPath('quote');
        $this->noBooking();
    }

    public function test_quote_past_expiry_requires_new_search(): void
    {
        $payload = $this->payload();
        Clock::setTestNow('2026-11-27 00:11:00 UTC');
        $response = $this->postJson('/api/flights/bookings', $payload)->assertStatus(409)->assertJsonPath('quote_expired', true);
        $this->assertStringContainsString('tìm lại', $response->json('message'));
        $this->noBooking();
    }

    public function test_expired_quote_does_not_break_idempotent_successful_hold_retry(): void
    {
        config(['flights.quote_minutes' => 1]);
        $payload = $this->payload();
        $first = $this->postJson('/api/flights/bookings', $payload)->assertOk()->json('booking.id');
        Clock::setTestNow('2026-11-27 00:02:00 UTC');
        $this->postJson('/api/flights/bookings', $payload)->assertOk()->assertJsonPath('replayed', true)->assertJsonPath('booking.id', $first);
        $this->assertDatabaseCount('flight_bookings', 1);
        $this->assertDatabaseHas('flight_segments', ['id' => 1, 'demo_reserved' => 1]);
    }

    public function test_changing_expiry_cannot_extend_original_signed_quote(): void
    {
        $payload = $this->payload(); $payload['quote_expires_at'] = '2026-12-01T00:00:00+00:00';
        $this->postJson('/api/flights/bookings', $payload)->assertStatus(409)->assertJsonPath('price_changed', true)
            ->assertJsonPath('quote.expires_at', '2026-11-27T00:10:00+00:00');
        $this->noBooking();
    }

    public function test_missing_or_invalid_quote_expiry_has_consistent_field_error(): void
    {
        $payload = $this->payload();
        foreach ([null, 'invalid', '2026-11-27T07:10:00+07:00'] as $expiry) {
            $payload['quote_expires_at'] = $expiry;
            $this->postJson('/api/flights/bookings', $payload)->assertUnprocessable()->assertJsonValidationErrors('quote_expires_at');
        }
        $this->noBooking();
    }

    public function test_changed_price_requires_confirmation_and_then_can_be_held(): void
    {
        $payload = $this->payload();
        DB::table('flight_segments')->where('id', 1)->update(['demo_price' => 650000, 'revision' => 2]);
        Clock::setTestNow('2026-11-27 00:01:00 UTC');
        $quote = $this->postJson('/api/flights/bookings', $payload)->assertStatus(409)->assertJsonPath('price_changed', true)
            ->assertJsonPath('quote.total', 650000)->assertJsonPath('quote.expires_at', '2026-11-27T00:11:00+00:00')->json('quote');
        $this->noBooking();
        $payload = array_replace($payload, ['request_id' => (string) Str::uuid(), 'quote_hash' => $quote['quote_hash'], 'quote_expires_at' => $quote['expires_at']]);
        $this->postJson('/api/flights/bookings', $payload)->assertOk()->assertJsonPath('booking.total', 650000);
    }

    public function test_unsupported_cabin_fails_on_search_quote_and_hold_with_cabin_error(): void
    {
        $search = array_replace($this->searchInput(), ['cabin' => 'Thương gia']);
        $this->getJson('/api/flights/search?'.http_build_query($search))->assertUnprocessable()->assertJsonValidationErrors('cabin');
        $this->postJson('/api/flights/quote', $search + ['itineraries' => ['s_1']])->assertUnprocessable()->assertJsonValidationErrors('cabin');
        $payload = array_replace($this->payload(), ['cabin' => 'invented']);
        $response = $this->postJson('/api/flights/bookings', $payload)->assertUnprocessable()->assertJsonValidationErrors('cabin');
        $this->assertStringContainsString('chưa được hỗ trợ đặt vé', $response->json('errors.cabin.0'));
        $this->noBooking();
    }

    public function test_search_default_cabin_and_meta_use_same_supported_list(): void
    {
        $input = $this->searchInput(); unset($input['cabin']);
        $this->getJson('/api/flights/search?'.http_build_query($input))->assertOk()->assertJsonPath('outbound.items.0.cabin', 'Phổ thông');
        $this->getJson('/api/flights/meta')->assertOk()->assertJsonPath('demo_cabins', ['Phổ thông']);
    }

    public function test_adult_birth_date_claimed_as_child_is_rejected_at_kind_field(): void
    {
        $payload = $this->payload([$this->adult(), ['name' => 'Wrong Child', 'dob' => '1990-01-01', 'kind' => 'children']]);
        $response = $this->postJson('/api/flights/bookings', $payload)->assertUnprocessable()->assertJsonValidationErrors('passengers.1.kind');
        $this->assertSame('Hành khách 2 không khớp độ tuổi của nhóm trẻ em.', $response->json('errors')['passengers.1.kind'][0]);
        $this->noBooking();
    }

    public function test_one_year_old_infant_is_valid_and_original_price_formula_is_preserved(): void
    {
        $payload = $this->payload([$this->adult(), ['name' => 'Infant Guest', 'dob' => '2025-12-01', 'kind' => 'infants']]);
        $this->postJson('/api/flights/bookings', $payload)->assertOk()->assertJsonPath('booking.total', 1000000)->assertJsonPath('booking.seat_count', 2);
        $this->assertDatabaseHas('flight_segments', ['id' => 1, 'demo_reserved' => 2]);
    }

    public function test_age_boundaries_exactly_twelve_and_two_use_departure_not_today(): void
    {
        $payload = $this->payload([$this->adult('Turning Twelve', '2014-12-01'), ['name' => 'Turning Two', 'dob' => '2024-12-01', 'kind' => 'children']]);
        $this->postJson('/api/flights/bookings', $payload)->assertOk()->assertJsonPath('booking.seat_count', 2);
    }

    public function test_twelve_year_old_is_no_longer_child_and_two_year_old_no_longer_infant(): void
    {
        foreach ([['children', '2014-12-01'], ['infants', '2024-12-01']] as [$kind, $dob]) {
            $payload = $this->payload([$this->adult(), ['name' => 'Boundary Guest', 'dob' => $dob, 'kind' => $kind]]);
            $this->postJson('/api/flights/bookings', $payload)->assertUnprocessable()->assertJsonValidationErrors('passengers.1.kind');
        }
        $this->noBooking();
    }

    public function test_age_uses_origin_local_calendar_date_when_utc_is_previous_day(): void
    {
        DB::table('flight_segments')->where('id', 1)->update(['departure_at' => '2026-11-30 17:30:00', 'arrival_at' => '2026-11-30 19:30:00']);
        $payload = $this->payload([$this->adult('Local Birthday', '2014-12-01')]);
        $this->postJson('/api/flights/bookings', $payload)->assertOk();
    }

    public function test_round_trip_age_uses_first_outbound_instead_of_return_date(): void
    {
        $this->addReturn();
        $payload = $this->payload([$this->adult(), ['name' => 'Child Birthday On Return', 'dob' => '2014-12-02', 'kind' => 'children']], ['s_1', 's_2']);
        $this->postJson('/api/flights/bookings', $payload)->assertOk()->assertJsonCount(2, 'booking.legs');
        $this->assertSame(4, (int) DB::table('flight_segments')->sum('demo_reserved'));
    }

    public function test_provisional_age_thresholds_are_configurable(): void
    {
        config(['flights.passenger_age_min' => ['adults' => 16, 'children' => 2, 'infants' => 0]]);
        $payload = $this->payload([$this->adult(), ['name' => 'Configured Child', 'dob' => '2012-01-01', 'kind' => 'children']]);
        $this->postJson('/api/flights/bookings', $payload)->assertOk();
    }

    public function test_normalized_name_and_birth_date_duplicate_is_rejected(): void
    {
        $payload = $this->payload([$this->adult(' Nguyễn   Văn An '), $this->adult("nguyễn\u{00A0}văn an")]);
        $response = $this->postJson('/api/flights/bookings', $payload)->assertUnprocessable()->assertJsonValidationErrors('passengers.1.name');
        $this->assertStringContainsString('trùng họ tên và ngày sinh', $response->json('errors')['passengers.1.name'][0]);
        $this->noBooking();
    }

    public function test_same_name_with_different_birth_date_remains_valid(): void
    {
        $payload = $this->payload([$this->adult(), $this->adult('Fixture Adult', '1991-01-01')]);
        $this->postJson('/api/flights/bookings', $payload)->assertOk();
    }

    public function test_associative_passenger_indices_have_validation_error_instead_of_server_error(): void
    {
        $payload = $this->payload(); $payload['passengers'] = ['guest' => $this->adult()];
        $this->postJson('/api/flights/bookings', $payload)->assertUnprocessable()->assertJsonValidationErrors('passengers');
        $this->noBooking();
    }

    public function test_guest_picker_and_checkout_render_distinct_element_ids(): void
    {
        $html = view('transport.guest-picker')->render().view('flights.results')->render();
        $document = new \DOMDocument();
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $xpath = new \DOMXPath($document);
        $ids = [];
        foreach ($xpath->query('//*[@id]') as $element) $ids[] = $element->getAttribute('id');
        $this->assertSame(count($ids), count(array_unique($ids)), 'Search counts must not share an element ID with checkout passenger fields.');
        $this->assertSame(1, $xpath->query('//input[@name="passengers" and @type="hidden"]')->length);
    }

    public function test_third_hold_succeeds_fourth_is_rejected_and_other_customer_can_hold(): void
    {
        for ($index = 0; $index < 3; $index++) $this->postJson('/api/flights/bookings', $this->payload())->assertOk();
        $this->postJson('/api/flights/bookings', $this->payload())->assertUnprocessable()->assertJsonValidationErrors('booking');
        $this->assertDatabaseCount('flight_bookings', 3);
        Sanctum::actingAs(Customer::findOrFail(2));
        $this->postJson('/api/flights/bookings', $this->payload())->assertOk();
        $this->assertDatabaseHas('flight_segments', ['id' => 1, 'demo_reserved' => 4]);
    }

    public function test_parallel_holds_from_two_existing_held_create_only_one_more(): void
    {
        for ($index = 0; $index < 2; $index++) app(FlightBooking::class)->hold(1, $this->payload());
        $directory = storage_path('framework/testing');
        if (!is_dir($directory)) mkdir($directory, 0777, true);
        $barrier = $directory.'/flight-'.bin2hex(random_bytes(6));
        $workers = []; $paths = [$barrier];
        try {
            for ($index = 0; $index < 2; $index++) {
                $ready = $barrier.'.ready'.$index; $paths[] = $ready;
                $process = proc_open([PHP_BINARY, base_path('tests/Support/flight_customer_hold_worker.php'), self::$database, $barrier, $ready],
                    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
                $this->assertIsResource($process, 'Concurrent PHP worker must start.');
                fclose($pipes[0]);
                $workers[] = [$process, $pipes, $ready];
            }
            $deadline = microtime(true) + 10;
            do {
                clearstatcache();
                $readyCount = count(array_filter($workers, fn($worker) => is_file($worker[2])));
                if ($readyCount === 2) break;
                usleep(10000);
            } while (microtime(true) < $deadline);
            $this->assertSame(2, $readyCount, 'Both workers must be ready before concurrent release.');
            touch($barrier);
            $outcomes = [];
            foreach ($workers as [$process, $pipes]) {
                $output = stream_get_contents($pipes[1]); $errors = stream_get_contents($pipes[2]);
                fclose($pipes[1]); fclose($pipes[2]);
                $this->assertSame(0, proc_close($process), 'Concurrent worker failed.');
                $this->assertSame('', $errors, 'Worker must not emit PHP diagnostics.');
                $outcomes[] = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
            }
            $workers = [];
            $statuses = array_column($outcomes, 'status'); sort($statuses);
            $this->assertSame([200, 422], $statuses);
            $this->assertSame(1, count(array_filter($outcomes, fn($outcome) => $outcome['held'])));
            $rejected = array_values(array_filter($outcomes, fn($outcome) => !$outcome['held']));
            $this->assertSame(['booking'], $rejected[0]['errors']);
            $this->assertSame(3, DB::table('flight_bookings')->where(['customer_id' => 1, 'status' => 'held'])->count());
            $this->assertDatabaseHas('flight_segments', ['id' => 1, 'demo_reserved' => 3]);
            $this->assertDatabaseCount('flight_payments', 3);
        } finally {
            foreach ($workers as [$process, $pipes]) if (is_resource($process)) {
                proc_terminate($process);
                foreach ($pipes as $pipe) if (is_resource($pipe)) fclose($pipe);
                proc_close($process);
            }
            foreach ($paths as $path) if (is_file($path)) unlink($path);
        }
    }

    public function test_missing_customer_has_validation_error_without_inserting_order(): void
    {
        try { app(FlightBooking::class)->hold(999, $this->payload()); $this->fail('Missing customer must fail.'); }
        catch (ValidationException $error) { $this->assertArrayHasKey('customer_id', $error->errors()); }
        $this->noBooking();
    }

    public function test_valid_pay_cancel_and_expired_hold_release_remain_unchanged(): void
    {
        $this->addReturn();
        $first = $this->postJson('/api/flights/bookings', $this->payload(null, ['s_1', 's_2']))->assertOk()->json('booking.id');
        // Khách không tự đánh dấu đã trả tiền được nữa; chỉ Admin xác nhận sau khi nhận chuyển khoản.
        $this->postJson('/api/flights/bookings/'.$first.'/pay-demo', ['event_id' => (string) Str::uuid()])->assertNotFound();
        $this->assertContains($this->postJson('/api/admin/flights/bookings/'.$first.'/confirm-payment')->status(), [401, 403]);
        $this->assertDatabaseHas('flight_bookings', ['id' => $first, 'status' => 'held']);
        $paid = app(FlightBooking::class)->confirmByAdmin($first);
        $this->assertSame(['confirmed', 'succeeded'], [$paid['status'], $paid['payment_status']]);
        $this->assertDatabaseHas('flight_payments', ['booking_id' => $first, 'method' => 'bank_transfer', 'status' => 'succeeded']);
        $second = $this->postJson('/api/flights/bookings', $this->payload())->assertOk()->json('booking.id');
        $this->postJson('/api/flights/bookings/'.$second.'/cancel')->assertOk()->assertJsonPath('status', 'cancelled');
        $third = $this->postJson('/api/flights/bookings', $this->payload())->assertOk()->json('booking.id');
        Clock::setTestNow('2026-11-27 00:11:00 UTC');
        try { app(FlightBooking::class)->confirmByAdmin($third); $this->fail('An expired hold must not be confirmed.'); }
        catch (ValidationException $error) { $this->assertArrayHasKey('booking', $error->errors()); }
        $this->assertDatabaseHas('flight_bookings', ['id' => $third, 'status' => 'expired']);
        $this->assertSame(2, (int) DB::table('flight_segments')->sum('demo_reserved'), 'Only the confirmed round trip remains reserved.');
    }

    public function test_logo_gallery_includes_requested_brands_without_adding_catalog_airlines(): void
    {
        $before = DB::table('flight_airlines')->orderBy('id')->get()->toJson();
        $meta = $this->getJson('/api/flights/meta')->assertOk()->json();
        $this->assertCount(1, $meta['airlines'], 'Only catalog airlines belong in the search filter.');
        $this->assertCount(6, $meta['airline_brands']);
        $this->assertEqualsCanonicalizing(['VN', 'VJ', '9G', 'VU', 'QH', 'BL'], array_column($meta['airline_brands'], 'code'));
        foreach ($meta['airline_brands'] as $brand) {
            $this->assertStringContainsString('/image/airlines/', $brand['logo_url']);
        }
        $vn = collect($meta['airline_brands'])->firstWhere('code', 'VN');
        $this->assertSame($meta['airlines'][0], $vn, 'Existing catalog metadata takes precedence and is not duplicated.');
        $this->assertSame($before, DB::table('flight_airlines')->orderBy('id')->get()->toJson());
    }

    public function test_requested_airline_codes_use_catalog_domains_and_brand_fallback_without_code_changes(): void
    {
        // Synthetic fixtures in the disposable test DB, not verification of any airline's real website.
        foreach (['VJ', 'QH', 'BL', 'VU'] as $code) {
            $website = 'https://'.strtolower($code).'.airline.example.test';
            $data = ['code' => $code, 'name' => 'ISOLATED '.$code.' fixture', 'website_url' => $website, 'booking_url' => $website.'/booking'];
            $airline = app(FlightCatalog::class)->catalog('airlines', $data);
            // Exercise the missing-logo fallback independently of installed brand assets.
            config(['flights.airline_logos.'.$code => null]);
            $decorated = AirlineBrand::decorate($airline);
            $this->assertSame($code, $decorated['code']);
            $this->assertNull($decorated['logo_url']);
            $this->assertNull($decorated['logo_variant']);
            $this->assertSame($website.'/schedule', FlightStore::source($airline->id, $website.'/schedule'));
            try { FlightStore::source($airline->id, 'https://unrelated.example.test/schedule'); $this->fail('Unrelated schedule source must fail.'); }
            catch (ValidationException $error) { $this->assertArrayHasKey('source_url', $error->errors()); }
            try { app(FlightCatalog::class)->catalog('airlines', $data); $this->fail('Duplicate airline code must fail.'); }
            catch (ValidationException $error) { $this->assertArrayHasKey('code', $error->errors()); }
        }
        $this->assertDatabaseCount('flight_airlines', 5);
    }

    public function test_catalog_schedule_only_fixtures_filter_by_airline_and_preserve_local_times(): void
    {
        $airlineIds = [];
        foreach (['VJ', 'QH'] as $code) {
            $website = 'https://'.strtolower($code).'.airline.example.test';
            $airline = app(FlightCatalog::class)->catalog('airlines', ['code' => $code, 'name' => 'ISOLATED '.$code.' fixture', 'website_url' => $website, 'booking_url' => $website.'/booking']);
            $airlineIds[] = $airline->id;
            app(FlightCatalog::class)->save(['airline_id' => $airline->id, 'origin_id' => 1, 'destination_id' => 2, 'flight_number' => $code.'123',
                'departure_local' => '2026-12-01T10:00:00+07:00', 'arrival_local' => '2026-12-01T12:00:00+07:00',
                'source_url' => $website.'/isolated-synthetic-schedule', 'checked_at' => Clock::now('UTC')->toIso8601String(),
                'status' => 'scheduled', 'demo_price' => null, 'demo_capacity' => 0]);
        }
        $response = app(FlightSearch::class)->search($this->searchInput() + ['airline_id' => $airlineIds[0]]);
        $this->assertCount(1, $response['outbound']['items']);
        $offer = $response['outbound']['items'][0];
        $this->assertSame('VJ', $offer['legs'][0]['airline']['code']);
        $this->assertSame('schedule', $offer['mode']);
        $this->assertNull($offer['price']);
        $this->assertFalse($offer['bookable']);
        $this->assertSame('2026-12-01T10:00:00+07:00', $offer['legs'][0]['departure_local']);
        $this->assertSame('2026-12-01T12:00:00+07:00', $offer['legs'][0]['arrival_local']);
        $this->assertSame('2026-12-01T03:00:00+00:00', $offer['legs'][0]['departure_utc']);
        $this->assertSame(120, $offer['duration_minutes']);
        $this->assertSame('checked', $response['outbound']['coverage'][0]->status);
        $this->assertSame(0, DB::table('flight_segments')->select('airline_id', 'flight_number', 'flight_date', 'origin_id')
            ->groupBy('airline_id', 'flight_number', 'flight_date', 'origin_id')->havingRaw('COUNT(*) > 1')->get()->count());
    }

    public function test_new_airline_no_flights_evidence_does_not_mark_another_airline_or_day_as_checked(): void
    {
        $airline = app(FlightCatalog::class)->catalog('airlines', ['code' => 'VJ', 'name' => 'ISOLATED VJ fixture',
            'website_url' => 'https://vj.airline.example.test', 'booking_url' => 'https://vj.airline.example.test/booking']);
        $input = $this->searchInput() + ['airline_id' => $airline->id];
        $initial = app(FlightSearch::class)->search($input);
        $this->assertSame('unresearched', $initial['outbound']['state']);
        app(FlightCatalog::class)->check(['airline_id' => $airline->id, 'origin_id' => 1, 'destination_id' => 2, 'flight_date' => '2026-12-01',
            'status' => 'no_flights', 'source_url' => 'https://vj.airline.example.test/isolated-no-flight-evidence', 'checked_at' => Clock::now('UTC')->toIso8601String()]);
        $checked = app(FlightSearch::class)->search($input);
        $this->assertSame('checked', $checked['outbound']['state']);
        $this->assertSame('no_flights', $checked['outbound']['coverage'][0]->status);
        $this->assertCount(0, $checked['outbound']['items']);
        $unknownDay = app(FlightSearch::class)->search(array_replace($input, ['departure' => '2026-12-02']));
        $this->assertSame('unresearched', $unknownDay['outbound']['state']);
        $this->assertCount(0, $unknownDay['outbound']['coverage']);
        $otherAirline = app(FlightSearch::class)->search(array_replace($input, ['airline_id' => 1]));
        $this->assertSame('available', $otherAirline['outbound']['state']);
        $this->assertCount(0, $otherAirline['outbound']['coverage']);
    }

    public function test_searchable_airport_picker_preserves_native_search_fields_and_accessible_controls(): void
    {
        $document = new \DOMDocument();
        @$document->loadHTML('<?xml encoding="utf-8" ?><form>'.view('transport.airport-picker')->render().'</form>');
        $xpath = new \DOMXPath($document);
        foreach (['origin', 'destination'] as $side) {
            $select = $xpath->query('//select[@name="'.$side.'"]')->item(0);
            $this->assertNotNull($select);
            $this->assertSame('flight-'.$side, $select->getAttribute('id'));
            $this->assertTrue($select->hasAttribute('required'));
            $this->assertTrue($select->hasAttribute('hidden'));
            $trigger = $xpath->query('//button[@data-airport-for="flight-'.$side.'"]')->item(0);
            $this->assertNotNull($trigger);
            $this->assertSame('dialog', $trigger->getAttribute('aria-haspopup'));
            foreach (explode(' ', $trigger->getAttribute('aria-labelledby')) as $label) $this->assertSame(1, $xpath->query('//*[@id="'.$label.'"]')->length);
        }
        $this->assertSame(1, $xpath->query('//input[@role="combobox" and not(@name)]')->length, 'Search text must not replace the selected airport IDs in FormData.');
        $this->assertSame(1, $xpath->query('//*[@id="flight-airport-options" and @role="listbox"]')->length);
        $this->assertSame(1, $xpath->query('//button[@data-swap-route]')->length);
    }

    public function test_popular_airport_tabs_render_with_valid_unique_ids_and_keyboard_navigation_contract(): void
    {
        $document = new \DOMDocument();
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.view('flights.popular')->render());
        $xpath = new \DOMXPath($document);
        $this->assertSame(3, $xpath->query('//button[@role="tab"]')->length);
        $this->assertSame(1, $xpath->query('//button[@role="tab" and @aria-selected="true" and @tabindex="0"]')->length);
        foreach ($xpath->query('//button[@role="tab"]') as $tab) {
            $this->assertSame(1, $xpath->query('//*[@id="'.$tab->getAttribute('aria-controls').'" and @role="tabpanel"]')->length);
            $this->assertSame('button', $tab->getAttribute('type'));
        }
        $ids = [];
        foreach ($xpath->query('//*[@id]') as $node) $ids[] = $node->getAttribute('id');
        $this->assertSame(count($ids), count(array_unique($ids)));
    }

    public function test_international_airport_metadata_has_country_labels_without_rewriting_catalog_rows(): void
    {
        $manifest = json_decode(file_get_contents(base_path('docs/data/flight-airports-international-2026-11-27.json')), true, 512, JSON_THROW_ON_ERROR);
        $before = [];
        foreach ($manifest['airports'] as $entry) {
            $row = app(FlightCatalog::class)->catalog('airports', $entry['data']);
            $before[$row->id] = FlightStore::json($row);
        }
        $airports = collect($this->getJson('/api/flights/meta')->assertOk()->json('airports'));
        foreach ($manifest['airports'] as $entry) {
            $airport = $airports->firstWhere('code', $entry['data']['code']);
            $this->assertSame($entry['country_code'], $airport['country_code']);
            $this->assertSame($entry['country_name'], $airport['country_name']);
            $this->assertSame($manifest['utc_offsets'][$airport['code']], Clock::now('UTC')->setTimezone($airport['timezone'])->format('P'));
            $this->assertSame($before[$airport['id']], FlightStore::json(DB::table('flight_airports')->find($airport['id'])));
        }
        $this->assertSame('VN', $airports->firstWhere('code', 'HAN')['country_code']);
        $this->assertDatabaseCount('flight_airports', 6);
    }

    public function test_international_search_uses_origin_airport_day_when_japan_is_already_tomorrow(): void
    {
        $airport = app(FlightCatalog::class)->catalog('airports', ['code' => 'NRT', 'name' => 'Isolated Narita fixture', 'city' => 'Tokyo', 'timezone' => 'Asia/Tokyo']);
        Clock::setTestNow('2026-11-27 15:30:00 UTC'); // 00:30 on Nov 28 in Tokyo, 22:30 on Nov 27 in Vietnam.
        $input = array_replace($this->searchInput(), ['origin_id' => $airport->id, 'destination_id' => 1, 'departure' => '2026-11-27']);
        $this->getJson('/api/flights/search?'.http_build_query($input))->assertUnprocessable()->assertJsonValidationErrors('departure');
        $input['departure'] = '2026-11-28';
        $this->getJson('/api/flights/search?'.http_build_query($input))->assertOk()->assertJsonPath('outbound.state', 'unresearched')->assertJsonCount(0, 'outbound.items');
        $this->assertDatabaseCount('flight_schedule_checks', 0);
    }
}
