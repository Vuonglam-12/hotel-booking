<?php

namespace App\Services\Flights;

class AirlineBrand
{
    /** Display-only logos; this does not add airlines or availability to the catalog. */
    public static function displayBrands(iterable $airlines): array
    {
        $brands = [];
        foreach ($airlines as $airline) {
            $brand = self::decorate($airline);
            $brands[strtoupper($brand['code'])] = $brand;
        }
        foreach (config('flights.airline_logos', []) as $code => $logo) {
            if (isset($brands[$code]) || empty($logo['name'])) continue;
            $brand = self::decorate(['code' => $code, 'name' => $logo['name']]);
            if ($brand['logo_url']) $brands[$code] = $brand;
        }
        return array_values($brands);
    }

    public static function decorate(array|object $airline): array
    {
        $row = (array) $airline;
        $logo = config('flights.airline_logos.'.strtoupper($row['code'] ?? ''));
        $path = $logo['path'] ?? null;
        $exists = $path && is_file(public_path($path));
        return array_merge($row, [
            'logo_url' => $exists ? asset($path).'?v='.filemtime(public_path($path)) : null,
            'logo_variant' => $exists ? ($logo['variant'] ?? 'on-light') : null,
        ]);
    }
}
