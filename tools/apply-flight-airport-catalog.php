<?php

// Reviewed catalog data only. No migrations, schedule fixtures or direct application DB writes.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Flights\{FlightCatalog, FlightSearch, FlightStore};
use Illuminate\Support\Facades\DB;

$manifestName = 'flight-airports'.(in_array('--international', $argv, true) ? '-international' : '').'-2026-11-27';
$manifest = FlightStore::decode(file_get_contents(dirname(__DIR__).'/docs/data/'.$manifestName.'.json'));
$apply = in_array('--apply', $argv, true);
if (!FlightStore::ready()) throw new RuntimeException('Flight tables must already exist.');
if ($apply && FlightStore::now()->setTimezone('Asia/Bangkok')->toDateString() !== $manifest['review_date']) throw new RuntimeException('Reverify the dated airport manifest before applying on another date.');
$existingAirports = DB::table('flight_airports')->orderBy('id')->get()->all();
$snapshot = function (): array {
    $result = [];
    foreach (['flight_airlines', 'flight_segments', 'flight_schedule_checks', 'flight_demo_itineraries', 'flight_itinerary_legs',
        'flight_bookings', 'flight_booking_legs', 'flight_payments', 'flight_schedule_changes'] as $table) {
        $rows = DB::table($table)->orderBy('id')->get()->all();
        $result[$table] = ['count' => count($rows), 'sha256' => hash('sha256', FlightStore::json($rows))];
    }
    return $result;
};
$before = $snapshot();
$work = function () use ($manifest, $apply): array {
    $results = []; $seen = [];
    foreach ($manifest['airports'] as $entry) {
        $row = $entry['data'];
        if (!$entry['source_ids'] || isset($seen[$row['code']])) throw new RuntimeException('Missing source or duplicate airport in manifest.');
        foreach ($entry['source_ids'] as $source) if (!isset($manifest['sources'][$source])) throw new RuntimeException('Unknown airport source.');
        $seen[$row['code']] = true;
        $existing = DB::table('flight_airports')->where('code', $row['code'])->first();
        if ($existing) {
            foreach ($row as $field => $value) if ($existing->$field !== $value) throw new RuntimeException('Existing airport differs; no overwrite authorized.');
            $results[] = ['action' => 'already_present', 'airport' => $existing];
        } else $results[] = ['action' => $apply ? 'added' : 'would_add', 'airport' => $apply ? app(FlightCatalog::class)->catalog('airports', $row) : (object) $row];
    }
    return $results;
};
$results = $apply ? FlightStore::atomic($work) : $work();
foreach ($existingAirports as $existing) if (FlightStore::json(DB::table('flight_airports')->find($existing->id)) !== FlightStore::json($existing)) throw new RuntimeException('An existing airport changed during this operation.');
$duplicates = DB::table('flight_airports')->select('code')->groupBy('code')->havingRaw('COUNT(*) > 1')->get()->count();
if ($duplicates) throw new RuntimeException('Duplicate airport codes detected.');
$searchChecks = [];
$han = DB::table('flight_airports')->where('code', 'HAN')->first();
$metaCodes = app(FlightCatalog::class)->meta()['airports']->pluck('code')->all();
foreach ($results as $result) {
    $airport = $result['airport'];
    $offset = FlightStore::now()->setTimezone($airport->timezone)->format('P');
    if ($offset !== ($manifest['utc_offsets'][$airport->code] ?? '+07:00')) throw new RuntimeException('Unexpected current airport UTC offset.');
    if (!isset($airport->id)) continue;
    if (!in_array($airport->code, $metaCodes, true)) throw new RuntimeException('Airport missing from customer/admin metadata.');
    $search = app(FlightSearch::class)->search(['origin_id' => $airport->id, 'destination_id' => $han->id, 'departure' => FlightStore::now()->setTimezone($airport->timezone)->toDateString(),
        'journey_type' => 'one-way', 'cabin' => 'Phổ thông', 'adults' => 1, 'children' => 0, 'infants' => 0]);
    $searchChecks[] = ['origin' => $airport->code, 'destination' => 'HAN', 'utc_offset' => $offset,
        'state' => $search['outbound']['state'], 'items' => count($search['outbound']['items'])];
}
$after = $snapshot();
if ($before !== $after) throw new RuntimeException('A protected Flights table changed during this operation; inspect concurrent activity.');
$report = ['executed_at' => FlightStore::now()->toIso8601String(), 'mode' => $apply ? 'apply' : 'audit',
    'before_airports' => count($existingAirports), 'after_airports' => DB::table('flight_airports')->count(),
    'added' => count(array_filter($results, fn($result) => $result['action'] === 'added')), 'catalog' => $results,
    'existing_airports_unchanged' => true, 'duplicate_codes' => $duplicates, 'search_checks' => $searchChecks,
    'protected_tables_before' => $before, 'protected_tables_after' => $after];
$reportPath = storage_path('app/'.$manifestName.'-'.($apply ? 'apply' : 'audit').'.json');
if (!is_file($reportPath) || !$apply || $report['added'] > 0) file_put_contents($reportPath, json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo FlightStore::json(['mode' => $report['mode'], 'before' => $report['before_airports'], 'after' => $report['after_airports'],
    'added' => $report['added'], 'codes' => array_map(fn($result) => $result['airport']->code, $results), 'duplicate_codes' => $duplicates,
    'search_checks' => count($searchChecks), 'existing_airports_unchanged' => true, 'protected_tables_unchanged' => true]).PHP_EOL;
