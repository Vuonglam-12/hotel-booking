<?php

namespace App\Services\Flights;

interface OfficialScheduleSource
{
    /** Return dated flight/no_flights records from an authenticated official airline API, with source and checked_at. */
    public function fetch(int $days): array;
}
