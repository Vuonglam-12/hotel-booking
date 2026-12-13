<?php
namespace App\Console\Commands;
use App\Services\Flights\{FlightStore, FlightBooking};
use Illuminate\Console\Command;
class ExpireFlightBookings extends Command
{
    protected $signature = 'flights:expire';
    protected $description = 'Release all legs of expired Demo flight holds atomically.';
    public function handle(): int
    {
        if (!FlightStore::ready()) { $this->info('Flight tables not installed; skipped.'); return self::SUCCESS; }
        $released = app(FlightBooking::class)->expire();
        $directory = storage_path('app/private');
        if (!is_dir($directory)) mkdir($directory, 0700, true);
        file_put_contents($directory.'/flight-expiry-heartbeat.json', FlightStore::json(['checked_at' => FlightStore::now()->toIso8601String(), 'released' => $released, 'trigger' => getenv('HOTEL_BOOKING_SCHEDULER') === '1' ? 'windows_scheduler' : 'manual_cli']), LOCK_EX);
        $this->info('Expired flight holds: '.$released); return self::SUCCESS;
    }
}
