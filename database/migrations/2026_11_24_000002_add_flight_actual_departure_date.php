<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('flight_segments', 'departure_date')) {
            Schema::table('flight_segments', fn(Blueprint $t) => $t->date('departure_date')->nullable()->index());
            foreach (DB::table('flight_segments')->get() as $segment) {
                $airport = DB::table('flight_airports')->find($segment->origin_id);
                $date = \Carbon\CarbonImmutable::parse($segment->departure_at, 'UTC')->setTimezone($airport->timezone)->toDateString();
                DB::table('flight_segments')->where('id', $segment->id)->update(['departure_date' => $date]);
            }
        }
    }
    public function down(): void { /* Preserve schedule identity/date history on rollback. */ }
};
