<?php
namespace App\Console\Commands;
use App\Services\Flights\FlightStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class SetupFlightCatalog extends Command
{
    protected $signature = 'flights:setup-catalog';
    protected $description = 'Create the initial official airline/airport catalog without inventing dated flight schedules.';
    public function handle(): int
    {
        if (!FlightStore::ready()) { $this->error('Run the flight-only migration first.'); return self::FAILURE; }
        DB::transaction(function () {
            DB::table('flight_airlines')->insertOrIgnore(['code' => 'VN', 'name' => 'Vietnam Airlines', 'website_url' => 'https://www.vietnamairlines.com', 'booking_url' => 'https://www.vietnamairlines.com/vn/vi/', 'created_at' => FlightStore::now(), 'updated_at' => FlightStore::now()]);
            foreach ([['code' => 'HAN', 'name' => 'Sân bay quốc tế Nội Bài', 'city' => 'Hà Nội', 'timezone' => 'Asia/Bangkok'], ['code' => 'SGN', 'name' => 'Sân bay quốc tế Tân Sơn Nhất', 'city' => 'TP.HCM', 'timezone' => 'Asia/Ho_Chi_Minh']] as $airport) DB::table('flight_airports')->insertOrIgnore($airport + ['created_at' => FlightStore::now(), 'updated_at' => FlightStore::now()]);
        });
        $this->info('Catalog ready: Vietnam Airlines, HAN and SGN. No dated flights or checked/no-flight days fabricated.'); return self::SUCCESS;
    }
}
