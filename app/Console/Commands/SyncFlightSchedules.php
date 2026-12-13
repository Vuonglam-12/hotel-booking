<?php
namespace App\Console\Commands;
use App\Services\Flights\{FlightStore, FlightCatalog, OfficialScheduleSource};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class SyncFlightSchedules extends Command
{
    protected $signature = 'flights:sync {--days=7}';
    protected $description = 'Sync only when an authenticated official airline adapter is installed.';
    public function handle(): int
    {
        $adapter = config('flights.official_adapter');
        if (!$adapter) { $this->info('No official airline API configured. No schedule data changed.'); return self::SUCCESS; }
        if (!FlightStore::ready() || !is_subclass_of($adapter, OfficialScheduleSource::class)) { $this->error('Official schedule adapter or schema is not ready.'); return self::FAILURE; }
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT);
        if (!$days || $days > 31) { $this->error('days must be 1–31.'); return self::FAILURE; }
        try {
            $rows = app($adapter)->fetch($days);
            FlightStore::atomic(function () use ($rows) {
                $catalog = app(FlightCatalog::class);
                foreach ($rows as $row) {
                    if (($row['record_type'] ?? '') === 'no_flights') { $catalog->check($row + ['status' => 'no_flights'], false); continue; }
                    $row += ['demo_price' => null, 'demo_capacity' => 0, 'status' => 'scheduled'];
                    $normalized = $catalog->normalize($row);
                    $existing = DB::table('flight_segments')->where(collect($normalized)->only(['airline_id','flight_number','flight_date','origin_id'])->all())->first();
                    if ($existing && \Carbon\CarbonImmutable::parse($existing->checked_at, 'UTC')->greaterThan(\Carbon\CarbonImmutable::parse($row['checked_at']))) continue;
                    // API schedules cannot overwrite locally configured Demo prices, capacity or reservations.
                    if ($existing) $row = array_merge($row, ['demo_price' => $existing->demo_price, 'demo_capacity' => $existing->demo_capacity]);
                    $catalog->save($row, $existing?->id);
                }
            });
            $this->info('Official schedules synchronized.'); return self::SUCCESS;
        } catch (\Throwable) { $this->error('Official synchronization failed; the batch was not committed. Check the adapter/source without logging credentials.'); return self::FAILURE; }
    }
}
