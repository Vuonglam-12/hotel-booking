<?php

namespace App\Services\Flights;

use Carbon\CarbonImmutable as Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class FlightStore
{
    public static function ready(): bool { return Schema::hasTable('flight_segments') && Schema::hasTable('flight_payments'); }
    public static function now(): Clock { return Clock::now('UTC'); }
    public static function json($value): string { return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR); }
    public static function decode($value): array { return is_string($value) ? json_decode($value, true, 512, JSON_THROW_ON_ERROR) : (array) $value; }
    public static function fail(string $field, string $message): never { throw ValidationException::withMessages([$field => $message]); }
    public static function atomic(callable $callback)
    {
        // A small catalog uses one inventory gate. All hold/pay/expire/schedule writes use this lock first.
        return DB::transaction(function () use ($callback) {
            if (!DB::table('flight_inventory_lock')->where('id', 1)->lockForUpdate()->first()) throw new \RuntimeException('Flight inventory gate is missing.');
            return $callback();
        }, 5);
    }
    public static function airline(int $id): object { return DB::table('flight_airlines')->find($id) ?? abort(404, 'Không tìm thấy hãng bay.'); }
    public static function airport(int $id): object { return DB::table('flight_airports')->find($id) ?? abort(404, 'Không tìm thấy sân bay.'); }

    public static function source(int $airlineId, string $url): string
    {
        $airline = self::airline($airlineId);
        $parts = parse_url($url); $host = strtolower($parts['host'] ?? '');
        $official = preg_replace('/^www\./', '', strtolower(parse_url($airline->website_url, PHP_URL_HOST) ?? ''));
        if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) || ($parts['port'] ?? 443) !== 443
            || !$official || !($host === $official || str_ends_with($host, '.'.$official))) {
            self::fail('source_url', 'Nguồn phải là URL HTTPS thuộc website chính thức của hãng đã chọn.');
        }
        return $url;
    }

    public static function localUtc(string $value, string $timezone, string $field): Clock
    {
        try {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2})?(Z|[+-]\d{2}:\d{2})?$/D', $value, $match)) throw new \RuntimeException();
            $explicit = !empty($match[1]);
            $date = Clock::parse($value, $timezone);
            $local = substr($value, 0, 16);
            if ($date->setTimezone($timezone)->format('Y-m-d\TH:i') !== $local) throw new \RuntimeException();
            if (!$explicit) {
                $wall = Clock::parse($local, 'UTC')->getTimestamp(); $matches = [];
                foreach ((new \DateTimeZone($timezone))->getTransitions($date->timestamp - 172800, $date->timestamp + 172800) ?: [] as $transition) {
                    $candidate = Clock::createFromTimestampUTC($wall - $transition['offset']);
                    if ($candidate->setTimezone($timezone)->format('Y-m-d\TH:i') === $local) $matches[$candidate->timestamp] = true;
                }
                if (count($matches) > 1) self::fail($field, 'Giờ địa phương bị trùng do đổi múi giờ; nhập ISO 8601 kèm độ lệch UTC.');
            }
            return $date->utc();
        } catch (ValidationException $error) { throw $error; }
        catch (\Throwable) { self::fail($field, 'Ngày giờ không hợp lệ với múi giờ của sân bay.'); }
    }
}
