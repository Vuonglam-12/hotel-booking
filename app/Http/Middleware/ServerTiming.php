<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Local-only timing aid. Adds `Server-Timing` (shown in the browser's DevTools → Network → Timing) so a slow page can be
 * told apart: time spent in PHP/SQL versus time spent waiting in the single-threaded dev server's queue.
 * Requests slower than 700 ms are also written to storage/logs/slow-requests.log. Does nothing outside `local`.
 */
final class ServerTiming
{
    public function handle(Request $request, Closure $next)
    {
        if (!app()->environment('local')) return $next($request);
        $start = defined('LARAVEL_START') ? LARAVEL_START : microtime(true);
        $queries = 0; $sqlMs = 0.0;
        DB::listen(function ($query) use (&$queries, &$sqlMs) { $queries++; $sqlMs += $query->time; });
        $response = $next($request);
        $total = (microtime(true) - $start) * 1000;
        $response->headers->set('Server-Timing', sprintf('app;dur=%.0f, db;dur=%.0f;desc="%d queries"', $total, $sqlMs, $queries), false);
        if ($total > 700) {
            @file_put_contents(storage_path('logs/slow-requests.log'),
                sprintf("%s %s %s %.0f ms (sql %.0f ms, %d queries)\n", now()->toDateTimeString(), $request->method(), $request->path(), $total, $sqlMs, $queries), FILE_APPEND | LOCK_EX);
        }
        return $response;
    }
}
