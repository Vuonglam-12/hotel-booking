<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Điểm + tối đa 5 đánh giá gần đây của Google Maps cho một khách sạn (Places API New).
 * Chỉ hiển thị, có ghi nguồn; không lưu nội dung đánh giá vào cơ sở dữ liệu, chỉ cache ngắn.
 * Không có khóa / Place ID / lỗi mạng: trả available=false (không bao giờ làm hỏng trang).
 */
class GooglePlacesReviews
{
    public function enabled(): bool
    {
        return (string) config('services.google_places.api_key') !== '';
    }

    public static function validPlaceId(?string $id): bool
    {
        return $id !== null && preg_match('/^[A-Za-z0-9_-]{10,200}$/', $id) === 1;
    }

    public function forPlace(?string $placeId): array
    {
        $none = ['available' => false];
        if (!$this->enabled() || !self::validPlaceId($placeId)) return $none;
        $key = 'google-places:'.sha1($placeId);
        $hit = Cache::get($key);
        if (is_array($hit)) return $hit;
        try {
            $response = Http::timeout((int) config('services.google_places.timeout', 6))->acceptJson()->withHeaders([
                'X-Goog-Api-Key' => (string) config('services.google_places.api_key'),
                'X-Goog-FieldMask' => 'rating,userRatingCount,googleMapsUri,reviews',
            ])->get(rtrim((string) config('services.google_places.base_url'), '/').'/places/'.$placeId, ['languageCode' => 'vi']);
            if (!$response->successful()) throw new \RuntimeException('HTTP '.$response->status());
            $data = $this->present((array) $response->json());
        } catch (\Throwable $e) {
            Log::warning('Google Places reviews unavailable.', ['error' => $e->getMessage()]);
            Cache::put($key, $none, 600); // lỗi: thử lại sau 10 phút, tránh gọi dồn
            return $none;
        }
        Cache::put($key, $data, (int) config('services.google_places.cache_seconds', 3600));
        return $data;
    }

    private function present(array $d): array
    {
        $reviews = [];
        foreach (array_slice((array) ($d['reviews'] ?? []), 0, 5) as $r) {
            $text = trim((string) ($r['text']['text'] ?? $r['originalText']['text'] ?? ''));
            $reviews[] = [
                'author' => mb_substr((string) ($r['authorAttribution']['displayName'] ?? 'Người dùng Google'), 0, 80),
                'author_url' => $this->safeUrl($r['authorAttribution']['uri'] ?? null),
                'photo_url' => $this->safeUrl($r['authorAttribution']['photoUri'] ?? null),
                'rating' => max(0, min(5, (int) ($r['rating'] ?? 0))),
                'text' => mb_substr($text, 0, 1200),
                'when' => mb_substr((string) ($r['relativePublishTimeDescription'] ?? ''), 0, 60),
            ];
        }
        $rating = isset($d['rating']) ? round((float) $d['rating'], 1) : null;
        return [
            'available' => $rating !== null || $reviews !== [],
            'rating' => $rating, 'count' => (int) ($d['userRatingCount'] ?? 0),
            'maps_url' => $this->safeUrl($d['googleMapsUri'] ?? null), 'reviews' => $reviews,
        ];
    }

    private function safeUrl(mixed $url): ?string
    {
        return is_string($url) && preg_match('#^https://#i', $url) === 1 ? $url : null;
    }
}
