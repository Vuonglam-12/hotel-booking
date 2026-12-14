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
}
