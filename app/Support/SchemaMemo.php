<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Does this table/column exist?" asks MySQL's information_schema every single time, and the booking path asks dozens of
 * times per request (once per room type). A table that exists keeps existing, so a positive answer is remembered for the
 * request and for ten minutes across requests. A negative answer is never remembered: a migration may add it any moment.
 */
final class SchemaMemo
{
    private static array $seen = [];

    public static function hasTable(string $table): bool
    {
        return self::remember('t:'.$table, fn () => Schema::hasTable($table));
    }

    public static function hasColumn(string $table, string $column): bool
    {
        return self::remember('c:'.$table.'.'.$column, fn () => Schema::hasColumn($table, $column));
    }

    /** For code that deliberately drops/recreates tables (tests, one-off tools). */
    public static function forget(): void
    {
        self::$seen = [];
        Cache::forget('schema-memo-version');
    }

    private static function remember(string $key, callable $probe): bool
    {
        $scope = DB::connection()->getDatabaseName().'|'.$key;
        if (isset(self::$seen[$scope])) return true;
        $cacheKey = 'schema-ok:'.md5($scope);
        try {
            if (Cache::get($cacheKey) === true) return self::$seen[$scope] = true;
        } catch (\Throwable) {
            // an unusable cache must never break booking: fall through to the real check
        }
        if (!$probe()) return false;
        self::$seen[$scope] = true;
        try { Cache::put($cacheKey, true, 600); } catch (\Throwable) {}
        return true;
    }
}
