<?php

// Dated data operation only. Defaults to read-only audit; writes exclusively through FlightCatalog.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Flights\{AirlineBrand, FlightCatalog, FlightSearch, FlightStore};
use Illuminate\Support\Facades\DB;

$manifest = FlightStore::decode(file_get_contents(dirname(__DIR__).'/docs/data/flight-source-review-2026-11-27.json'));
$apply = in_array('--apply', $argv, true);
if ($apply && FlightStore::now()->setTimezone($manifest['schedule_window']['timezone'])->toDateString() !== $manifest['review_date']) {
    throw new RuntimeException('This is a dated catalog review. Reverify official sources before applying on another date.');
}
if (!FlightStore::ready()) throw new RuntimeException('Flight tables must already exist. No migrations will be run.');
// This operation intentionally has no path for importing a flight without verified date/time evidence.
if ($manifest['flights'] || $manifest['no_flights_checks']) throw new RuntimeException('This review authorizes catalog entries only; dated schedules were not verified.');
$snapshot = function (): array {
    $result = [];
    foreach (['flight_airports', 'flight_segments', 'flight_schedule_checks', 'flight_demo_itineraries', 'flight_itinerary_legs',
        'flight_bookings', 'flight_booking_legs', 'flight_payments', 'flight_schedule_changes'] as $table) {
        $rows = DB::table($table)->orderBy('id')->get()->all();
        $result[$table] = ['count' => count($rows), 'sha256' => hash('sha256', FlightStore::json($rows))];
    }
    return $result;
};
$before = $snapshot();
$existingAirlines = DB::table('flight_airlines')->orderBy('id')->get()->all();
$results = [];
foreach ($manifest['catalog'] as $entry) {
    if ($entry['verification'] !== 'verified' || !$entry['evidence']) throw new RuntimeException('Unverified catalog entry refused.');
    $row = $entry['data'];
    $result = FlightStore::atomic(function () use ($row, $apply) {
        $existing = DB::table('flight_airlines')->where('code', $row['code'])->first();
        if ($existing) {
            foreach ($row as $field => $value) if ($existing->$field !== $value) throw new RuntimeException('Existing catalog differs; no overwrite authorized.');
            return ['action' => 'already_present', 'airline' => $existing];
        }
        return ['action' => $apply ? 'added' : 'would_add', 'airline' => $apply ? app(FlightCatalog::class)->catalog('airlines', $row) : (object) $row];
    });
    $results[] = ['action' => $result['action'], 'airline' => AirlineBrand::decorate($result['airline'])];
}
$after = $snapshot();
if ($before !== $after) throw new RuntimeException('A non-catalog Flights table changed during this operation; inspect concurrent activity.');
foreach ($existingAirlines as $existing) {
    if (FlightStore::json(DB::table('flight_airlines')->find($existing->id)) !== FlightStore::json($existing)) throw new RuntimeException('An existing airline changed during this operation.');
}
$duplicates = DB::table('flight_segments')->select('airline_id', 'flight_number', 'flight_date', 'origin_id')
    ->groupBy('airline_id', 'flight_number', 'flight_date', 'origin_id')->havingRaw('COUNT(*) > 1')->get()->count();
$searches = [];
$origin = DB::table('flight_airports')->where('code', 'HAN')->first();
$destination = DB::table('flight_airports')->where('code', 'SGN')->first();
foreach ($results as $result) {
    if (!isset($result['airline']['id']) || !$origin || !$destination) continue;
    $date = Carbon\CarbonImmutable::parse($manifest['schedule_window']['from']);
    for ($day = 0; $day < 7; $day++) {
        $input = ['origin_id' => $origin->id, 'destination_id' => $destination->id, 'departure' => $date->addDays($day)->toDateString(),
            'journey_type' => 'one-way', 'cabin' => 'Phổ thông', 'adults' => 1, 'children' => 0, 'infants' => 0, 'airline_id' => $result['airline']['id']];
        $response = app(FlightSearch::class)->search($input);
        $searches[] = ['code' => $result['airline']['code'], 'route' => 'HAN-SGN', 'date' => $input['departure'], 'state' => $response['outbound']['state'],
            'items' => count($response['outbound']['items']), 'coverage' => count($response['outbound']['coverage']), 'message' => $response['outbound']['message']];
    }
}
$report = ['executed_at' => FlightStore::now()->toIso8601String(), 'mode' => $apply ? 'apply_catalog' : 'audit', 'catalog' => $results,
    'existing_airlines_unchanged' => true, 'before' => $before, 'after' => $after, 'duplicate_segment_groups' => $duplicates,
    'airport_timezones' => ['HAN' => $origin?->timezone, 'SGN' => $destination?->timezone], 'searches' => $searches,
    'columns' => DB::select("SHOW COLUMNS FROM flight_segments WHERE Field IN ('demo_price', 'demo_capacity')"),
    'verified_real_schedules_imported' => 0, 'no_flights_markers_added' => 0];
$path = storage_path('app/flight-catalog-review-2026-11-27-'.($apply ? 'apply' : 'audit').'.json');
file_put_contents($path, json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo FlightStore::json($report).PHP_EOL;
