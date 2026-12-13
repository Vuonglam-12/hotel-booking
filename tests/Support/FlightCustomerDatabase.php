<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Owns only disposable local schemas. Does not migrate, reset or seed the application DB. */
final class FlightCustomerDatabase
{
    private static ?array $source = null;

    public static function connect(string $database, bool $create = false): void
    {
        self::$source ??= config('database.connections.mysql');
        self::guard($database);
        if ($create) {
            config(['database.connections.flight_test_server' => array_replace(self::$source, ['database' => null, 'url' => null])]);
            DB::connection('flight_test_server')->statement('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            DB::purge('flight_test_server');
        }
        config(['database.default' => 'mysql', 'database.connections.mysql' => array_replace(self::$source, ['database' => $database, 'url' => null]),
            'cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array', 'logging.default' => 'null']);
        DB::purge('mysql');
        if (DB::connection()->getDatabaseName() !== $database) throw new \RuntimeException('Test database isolation failed.');
        DB::statement('SET SESSION innodb_lock_wait_timeout = 8');
    }

    private static function guard(string $database): void
    {
        if (!self::$source || !in_array(self::$source['host'], ['127.0.0.1', 'localhost', '::1'], true)
            || !preg_match('/^hotel_flight_customer_test_[a-f0-9]{12}$/D', $database) || $database === self::$source['database']) {
            throw new \RuntimeException('Refusing an unsafe Flights test database.');
        }
    }

    public static function createTables(): void
    {
        self::guard(DB::connection()->getDatabaseName());
        Schema::create('customer', function (Blueprint $table) {
            $table->integer('id', true); $table->string('name'); $table->string('email')->unique();
            $table->string('password_hash'); $table->string('role')->default('user');
        });
        (require dirname(__DIR__, 2).'/database/migrations/2026_11_24_000001_create_flight_module.php')->up();
    }

    public static function resetFixtures(): void
    {
        self::guard(DB::connection()->getDatabaseName());
        foreach (['flight_schedule_changes', 'flight_payments', 'flight_booking_legs', 'flight_bookings', 'flight_itinerary_legs',
            'flight_demo_itineraries', 'flight_segments', 'flight_schedule_checks', 'flight_airports', 'flight_airlines', 'customer'] as $table) DB::table($table)->delete();
        foreach ([1, 2] as $id) DB::table('customer')->insert(['id' => $id, 'name' => 'Isolated test '.$id,
            'email' => 'fixture'.$id.'@example.test', 'password_hash' => 'unused-fixture', 'role' => 'user']);
        DB::table('flight_airlines')->insert(['id' => 1, 'code' => 'VN', 'name' => 'Isolated test airline',
            'website_url' => 'https://www.vietnamairlines.com', 'booking_url' => 'https://www.vietnamairlines.com/vn/vi/']);
        foreach ([1 => ['HAN', 'Hanoi'], 2 => ['SGN', 'HCMC']] as $id => [$code, $city]) DB::table('flight_airports')->insert([
            'id' => $id, 'code' => $code, 'name' => 'Isolated '.$code, 'city' => $city, 'timezone' => 'Asia/Ho_Chi_Minh']);
        // Synthetic fixtures only; never represented as an airline schedule.
        DB::table('flight_segments')->insert(['id' => 1, 'airline_id' => 1, 'flight_number' => 'VN123', 'origin_id' => 1, 'destination_id' => 2,
            'flight_date' => '2026-12-01', 'departure_date' => '2026-12-01', 'departure_at' => '2026-12-01 03:00:00',
            'arrival_at' => '2026-12-01 05:00:00', 'source_url' => 'https://www.vietnamairlines.com/#isolated-synthetic-test',
            'checked_at' => '2026-11-27 00:00:00', 'demo_price' => 500000, 'demo_capacity' => 20]);
    }

    public static function drop(string $database): void
    {
        self::guard($database);
        DB::purge('mysql');
        config(['database.connections.flight_test_server' => array_replace(self::$source, ['database' => null, 'url' => null])]);
        DB::connection('flight_test_server')->statement('DROP DATABASE `'.$database.'`');
        DB::purge('flight_test_server');
    }
}
