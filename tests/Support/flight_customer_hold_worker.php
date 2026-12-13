<?php

// A real concurrent HTTP hold in another PHP process; no credentials or auth tokens are written to disk.
require dirname(__DIR__, 2).'/vendor/autoload.php';
putenv('APP_ENV=testing');
putenv('APP_CONFIG_CACHE=storage/framework/testing/flights-no-config-cache.php');
putenv('LOG_CHANNEL=null');
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Customer;
use App\Services\Flights\FlightSearch;
use Carbon\CarbonImmutable as Clock;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\FlightCustomerDatabase;

try {
    FlightCustomerDatabase::connect($argv[1] ?? '');
    Clock::setTestNow('2026-11-27 00:00:00 UTC');
    Sanctum::actingAs(Customer::findOrFail(1));
    $groups = ['adults' => 1, 'children' => 0, 'infants' => 0];
    $quote = app(FlightSearch::class)->quote(['s_1'], $groups);
    $payload = $groups + ['itineraries' => ['s_1'], 'journey_type' => 'one-way', 'cabin' => 'Phổ thông',
        'request_id' => (string) Str::uuid(), 'quote_hash' => $quote['quote_hash'], 'quote_expires_at' => $quote['expires_at'],
        'passengers' => [['name' => 'Parallel Guest', 'dob' => '1990-01-01', 'kind' => 'adults']],
        'contact_email' => 'fixture@example.test', 'contact_phone' => '0900000000'];
    $barrier = $argv[2]; $ready = $argv[3];
    touch($ready);
    $deadline = microtime(true) + 10;
    while (!is_file($barrier) && microtime(true) < $deadline) { clearstatcache(true, $barrier); usleep(10000); }
    if (!is_file($barrier)) throw new RuntimeException('Barrier timed out.');
    $request = Request::create('/api/flights/bookings', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'], json_encode($payload));
    $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);
    $body = json_decode($response->getContent(), true);
    echo json_encode(['status' => $response->getStatusCode(), 'held' => isset($body['booking']), 'errors' => array_keys($body['errors'] ?? [])]);
} catch (Throwable $error) {
    // Keep unexpected SQL / request contents out of test output.
    echo json_encode(['worker_error' => get_class($error)]);
    exit(2);
}
