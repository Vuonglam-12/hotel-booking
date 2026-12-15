<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Gợi ý điểm nhận/trả xe. Có khóa GOOGLE_PLACES_API_KEY: dùng Google Places Autocomplete (New) thiên về khu vực thành phố đã chọn.
 * Không có khóa (hoặc Google lỗi): trả điểm hẹn phổ biến của thành phố để khách vẫn chọn nhanh được. Khóa chỉ nằm ở server.
 */
class CarPlaceSuggest
{
    public function enabled(): bool { return (string) config('services.google_places.api_key') !== ''; }

    /** @return array{provider:string,suggestions:list<array{text:string,detail:?string}>} */
    public function suggest(int $locationId, string $query): array
    {
        $city = DB::table('location')->where('id', $locationId)->first();
        if (!$city) return ['provider' => 'none', 'suggestions' => []];
        $query = trim(mb_substr($query, 0, 100));
        if ($query !== '' && $this->enabled()) {
            $hit = $this->google($city, $query);
            if ($hit !== null) return ['provider' => 'google', 'suggestions' => $hit];
        }
        // Miễn phí: Geoapify Autocomplete (đã dùng cho Lịch trình AI), cùng khóa GEOAPIFY_API_KEY.
        if ($query !== '' && (string) config('services.geoapify.api_key') !== '') {
            $hit = $this->geoapify($city, $query);
            if ($hit !== null) return ['provider' => 'geoapify', 'suggestions' => $hit];
        }
        return ['provider' => 'local', 'suggestions' => $this->common($city->name, $query)];
    }

    /** Điểm nhận xe thường gặp; lọc theo chữ khách đã gõ. */
    private function common(string $city, string $query): array
    {
        $all = [["Sân bay {$city}", 'Nhận xe tại sân bay'], ["Ga tàu / bến xe {$city}", null], ["Trung tâm {$city}", 'Khu vực trung tâm thành phố'], ["Khách sạn tại {$city}", 'Giao xe tận khách sạn (ghi rõ tên khách sạn)']];
        $needle = mb_strtolower($query);
        return array_values(array_map(fn ($r) => ['text' => $r[0], 'detail' => $r[1]],
            array_filter($all, fn ($r) => $needle === '' || str_contains(mb_strtolower($r[0]), $needle))));
    }

    private function geoapify(object $city, string $query): ?array
    {
        return Cache::remember('car-places-geo:'.sha1($city->name.'|'.mb_strtolower($query)), 600, function () use ($city, $query) {
            try {
                $params = ['text' => $query.' '.$city->name, 'lang' => 'vi', 'limit' => 6, 'filter' => 'countrycode:vn', 'format' => 'json', 'apiKey' => (string) config('services.geoapify.api_key')];
                if (isset($city->latitude, $city->longitude)) $params['bias'] = 'proximity:'.(float) $city->longitude.','.(float) $city->latitude;
                $r = Http::timeout(6)->acceptJson()->withOptions(['allow_redirects' => false])->get('https://api.geoapify.com/v1/geocode/autocomplete', $params);
                if (!$r->successful()) throw new \RuntimeException('HTTP '.$r->status());
                $out = [];
                foreach ((array) $r->json('results', []) as $p) {
                    $text = $p['formatted'] ?? null;
                    if (!is_string($text) || $text === '') continue;
                    $name = is_string($p['name'] ?? null) && $p['name'] !== '' ? $p['name'] : null;
                    $out[] = ['text' => mb_substr($name && !str_starts_with($text, $name) ? $name.', '.$text : $text, 0, 160), 'detail' => null];
                    if (count($out) >= 6) break;
                }
                return $out ?: null;
            } catch (\Throwable $e) {
                Log::warning('Geoapify autocomplete unavailable.', ['error' => preg_replace('/apiKey=[^&\s]+/', 'apiKey=***', $e->getMessage())]);
                return null;
            }
        });
    }

    private function google(object $city, string $query): ?array
    {
        $key = 'car-places:'.sha1($city->name.'|'.mb_strtolower($query));
        return Cache::remember($key, 600, function () use ($city, $query) {
            try {
                $body = ['input' => $query.' '.$city->name, 'languageCode' => 'vi', 'regionCode' => 'VN', 'includedRegionCodes' => ['vn']];
                if (isset($city->latitude, $city->longitude)) {
                    $body['locationBias'] = ['circle' => ['center' => ['latitude' => (float) $city->latitude, 'longitude' => (float) $city->longitude], 'radius' => 30000.0]];
                }
                $r = Http::timeout((int) config('services.google_places.timeout', 6))->acceptJson()->withHeaders([
                    'X-Goog-Api-Key' => (string) config('services.google_places.api_key'),
                    'X-Goog-FieldMask' => 'suggestions.placePrediction.text.text,suggestions.placePrediction.structuredFormat',
                ])->post(rtrim((string) config('services.google_places.base_url'), '/').'/places:autocomplete', $body);
                if (!$r->successful()) throw new \RuntimeException('HTTP '.$r->status());
                $out = [];
                foreach ((array) $r->json('suggestions', []) as $s) {
                    $p = $s['placePrediction'] ?? null;
                    $main = $p['structuredFormat']['mainText']['text'] ?? null;
                    $text = $p['text']['text'] ?? $main;
                    if (!is_string($text) || $text === '') continue;
                    $out[] = ['text' => mb_substr($text, 0, 160), 'detail' => is_string($p['structuredFormat']['secondaryText']['text'] ?? null) ? mb_substr($p['structuredFormat']['secondaryText']['text'], 0, 160) : null];
                    if (count($out) >= 6) break;
                }
                return $out;
            } catch (\Throwable $e) {
                Log::warning('Google Places autocomplete unavailable.', ['error' => $e->getMessage()]);
                return null;
            }
        });
    }

    /** Toạ độ để vẽ bản đồ: Geoapify (có khóa) → toạ độ trung tâm thành phố. approx=true khi chỉ là gần đúng. */
    public function geocode(int $locationId, string $query): ?array
    {
        $city = DB::table('location')->where('id', $locationId)->first();
        if (!$city) return null;
        $query = trim(mb_substr($query, 0, 160));
        $center = isset($city->latitude, $city->longitude) && $city->latitude !== null ? ['lat' => (float) $city->latitude, 'lon' => (float) $city->longitude, 'label' => $city->name, 'approx' => true] : null;
        if ($query === '' || (string) config('services.geoapify.api_key') === '') return $center;
        return Cache::remember('car-geocode:'.sha1($city->name.'|'.mb_strtolower($query)), 3600, function () use ($city, $query, $center) {
            try {
                $params = ['text' => $query.' '.$city->name, 'lang' => 'vi', 'limit' => 1, 'filter' => 'countrycode:vn', 'format' => 'json', 'apiKey' => (string) config('services.geoapify.api_key')];
                if ($center) $params['bias'] = 'proximity:'.$center['lon'].','.$center['lat'];
                $r = Http::timeout(6)->acceptJson()->withOptions(['allow_redirects' => false])->get('https://api.geoapify.com/v1/geocode/search', $params);
                if (!$r->successful()) throw new \RuntimeException('HTTP '.$r->status());
                $p = $r->json('results.0');
                if (is_array($p) && isset($p['lat'], $p['lon'])) {
                    // Chỉ nhận kết quả gần thành phố đã chọn (≤ 60 km) để tránh trùng tên ở nơi khác.
                    if (!$center || $this->km($center['lat'], $center['lon'], (float) $p['lat'], (float) $p['lon']) <= 60) return ['lat' => (float) $p['lat'], 'lon' => (float) $p['lon'], 'label' => (string) ($p['formatted'] ?? $query), 'approx' => false];
                }
            } catch (\Throwable $e) {
                Log::warning('Geoapify geocode unavailable.', ['error' => preg_replace('/apiKey=[^&\s]+/', 'apiKey=***', $e->getMessage())]);
            }
            return $center;
        });
    }

    private function km(float $la1, float $lo1, float $la2, float $lo2): float
    {
        $a = sin(deg2rad($la2 - $la1) / 2) ** 2 + cos(deg2rad($la1)) * cos(deg2rad($la2)) * sin(deg2rad($lo2 - $lo1) / 2) ** 2;
        return 6371 * 2 * asin(min(1, sqrt($a)));
    }
}
