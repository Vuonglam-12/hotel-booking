<?php

namespace App\Services\Itinerary;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Tìm và lưu ảnh cho địa điểm nguồn Google Sheet (chạy bằng lệnh itinerary:fetch-place-photos trên máy có internet).
 * Ưu tiên cột "Ảnh có quyền sử dụng" của bảng nguồn; không có thì tìm trên Wikimedia Commons theo tên và chỉ nhận khi tên khớp đủ.
 * Ảnh được tải về thư mục của dự án (trang chỉ cho phép ảnh cùng máy chủ), kèm bản ghi tác giả/giấy phép trong place-photos.json.
 */
final class PlacePhotoImporter
{
    private const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function jsonPath(): string { return config('itinerary-photos.path') ?: resource_path('content/itinerary/place-photos.json'); }
    public function dir(): string { return config('itinerary-photos.dir') ?: public_path('image/ai-places'); }

    public static function norm(string $name): string { return preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($name))); }

    /** Tên hiển thị và biến thể bỏ phần chi nhánh sau dấu gạch ("Quán A – Yersin" → "Quán A"). */
    public static function aliases(string $name): array
    {
        $short = trim(preg_split('/\s+[–—-]\s+/u', $name)[0] ?? $name);
        return array_values(array_unique(array_filter([$name, $short])));
    }

    public function covered(array $records, string $name): bool
    {
        $wanted = array_map($this->norm(...), self::aliases($name));
        foreach ($records['places'] ?? [] as $r) {
            if (!in_array('google_sheet', $r['providers'] ?? [], true)) continue;
            if (array_intersect($wanted, array_map($this->norm(...), $r['names'] ?? []))) return true;
        }
        return false;
    }

    /** Ứng viên (chưa tải ảnh): ['url','author','license','source_url','source','title','score'] hoặc null. */
    public function find(string $name, ?string $location, ?string $licensedUrl, float $minScore = 0.6, int $timeout = 15, bool $waitOnRateLimit = false): ?array
    {
        if ($licensedUrl && preg_match('#^https://#i', trim($licensedUrl))) {
            return ['url' => trim($licensedUrl), 'author' => 'Nguồn dữ liệu Angel', 'license' => 'Ảnh có quyền sử dụng (theo bảng nguồn)',
                'source_url' => trim($licensedUrl), 'source' => 'Bảng nguồn địa điểm', 'title' => 'cột "Ảnh có quyền sử dụng"', 'score' => 1.0];
        }
        $short = self::aliases($name)[0];
        $query = [
            'action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrnamespace' => 6, 'gsrlimit' => 8,
            'gsrsearch' => trim($short.' '.$location), 'prop' => 'imageinfo', 'iiprop' => 'url|mime|size|extmetadata', 'iiurlwidth' => 720,
            'iiextmetadatafilter' => 'Artist|LicenseShortName|ImageDescription|ObjectName'];
        $call = fn () => Http::acceptJson()->withUserAgent('Angel-Demo/1.0 (place photo importer; demo project)')->timeout($timeout)->get('https://commons.wikimedia.org/w/api.php', $query);
        $response = $call();
        if ($response->status() === 429 && $waitOnRateLimit) { // chạy bằng lệnh: chờ theo Retry-After (tối đa 45 giây) rồi thử lại một lần
            sleep(min(45, max(1, (int) $response->header('retry-after') ?: 30)));
            $response = $call();
        }
        // Lỗi tạm (429/5xx/mất mạng) KHÔNG được coi là "không có ảnh": ném lỗi để nơi gọi không ghi nhớ kết quả sai.
        if (!$response->successful()) throw new \RuntimeException('Wikimedia Commons trả HTTP '.$response->status());
        $tokens = array_values(array_filter(preg_split('/\s+/', Str::lower(Str::ascii($short))), fn ($t) => strlen($t) >= 2));
        $best = null;
        foreach ((array) $response->json('query.pages', []) as $page) {
            $info = $page['imageinfo'][0] ?? null;
            if (!$info || !isset(self::MIMES[$info['mime'] ?? '']) || ($info['thumbwidth'] ?? 0) < 400 || !str_starts_with((string) ($info['thumburl'] ?? ''), 'https://upload.wikimedia.org/')) continue;
            $meta = $info['extmetadata'] ?? [];
            $text = Str::lower(Str::ascii(($page['title'] ?? '').' '.strip_tags($meta['ImageDescription']['value'] ?? '').' '.strip_tags($meta['ObjectName']['value'] ?? '')));
            $score = $tokens ? count(array_filter($tokens, fn ($t) => str_contains($text, $t))) / count($tokens) : 0;
            if ($score < $minScore || ($best && $score <= $best['score'])) continue;
            $best = ['url' => $info['thumburl'], 'author' => trim(strip_tags($meta['Artist']['value'] ?? '')) ?: 'Không rõ tác giả',
                'license' => trim(strip_tags($meta['LicenseShortName']['value'] ?? '')) ?: 'Chưa xác minh giấy phép',
                'source_url' => $info['descriptionurl'] ?? null, 'source' => 'Wikimedia Commons', 'title' => $page['title'] ?? '', 'score' => round($score, 2)];
        }
        return $best;
    }

    /** Tải ảnh về thư mục dự án và trả bản ghi để ghi vào place-photos.json. */
    public function store(array $candidate, string $name): ?array
    {
        $response = Http::withUserAgent('Angel-Demo/1.0 (place photo importer)')->timeout(20)->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['https']]])->get($candidate['url']);
        if (!$response->successful() || strlen($response->body()) > 1_500_000) return null;
        $info = @getimagesizefromstring($response->body());
        $ext = self::MIMES[$info['mime'] ?? ''] ?? null;
        if (!$ext || ($info[0] ?? 0) < 300) return null;
        if (!is_dir($this->dir())) mkdir($this->dir(), 0775, true);
        $file = Str::slug(self::aliases($name)[0]) ?: 'dia-diem';
        $file = substr($file, 0, 60).'-'.substr(sha1($name), 0, 6).'.'.$ext;
        file_put_contents($this->dir().'/'.$file, $response->body());
        return ['names' => self::aliases($name), 'providers' => ['google_sheet'], 'reviewed_on' => now()->toDateString(), 'auto_matched' => true,
            'image' => ['url' => '/image/ai-places/'.$file, 'alt' => $name, 'author' => mb_substr($candidate['author'], 0, 250), 'source' => $candidate['source'],
                'source_url' => $candidate['source_url'], 'license' => $candidate['license'],
                'attribution_note' => 'Ảnh tìm tự động theo tên địa điểm cho bản demo; cần xem lại trước khi dùng công khai.']];
    }

    public function load(): array
    {
        $data = is_file($this->jsonPath()) ? json_decode(file_get_contents($this->jsonPath()), true) : null;
        return is_array($data) ? $data : ['places' => []];
    }

    public function save(array $data): void
    {
        $path = $this->jsonPath();
        if (is_file($path)) copy($path, $path.'.bak');
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL, LOCK_EX);
    }
}
