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

    /** Ảnh thu nhỏ của Wikimedia nằm ở upload.wikimedia.org hoặc thumb.wikimedia.org (Wikimedia đã chuyển một phần sang host sau). */
    public static function wikimediaUrl(string $url): bool
    {
        return preg_match('#^https://(upload|thumb)\.wikimedia\.org/#', $url) === 1;
    }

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

    /** Các cách gọi khác nhau của địa điểm: tên đầy đủ, bỏ chữ chung đầu tên ("Khu du lịch …"), phần sau dấu gạch. */
    public static function variants(string $name): array
    {
        $parts = preg_split('/\s+[–—-]\s+/u', $name);
        $out = [];
        foreach ($parts as $part) {
            $part = trim($part);
            $out[] = $part;
            $out[] = trim(preg_replace('/^(?:khu du lịch|khu vui chơi|khu|tiệm cà phê|nhà hàng chay|nhà hàng|quán|tiệm)\s+/iu', '', $part));
        }
        return array_values(array_filter(array_unique($out), fn ($v) => mb_strlen($v) >= 4));
    }

    /**
     * Ứng viên (chưa tải ảnh): ['url','author','license','source_url','source','title','score'] hoặc null.
     * $thorough=false (lúc mở lịch) chỉ thử 2 cách gọi để nhanh; lệnh dùng thorough=true.
     * Nếu MỌI nguồn đều lỗi mạng/giới hạn thì ném lỗi (không được coi là "không có ảnh").
     */
    public function find(string $name, ?string $location, ?string $licensedUrl, float $minScore = 0.6, int $timeout = 15, bool $waitOnRateLimit = false, bool $thorough = true): ?array
    {
        if ($licensedUrl && preg_match('#^https://#i', trim($licensedUrl))) {
            return ['url' => trim($licensedUrl), 'author' => 'Nguồn dữ liệu Angel', 'license' => 'Ảnh có quyền sử dụng (theo bảng nguồn)',
                'source_url' => trim($licensedUrl), 'source' => 'Bảng nguồn địa điểm', 'title' => 'cột "Ảnh có quyền sử dụng"', 'score' => 1.0];
        }
        $variants = array_slice(self::variants($name), 0, $thorough ? 4 : 2);
        $errors = [];
        $answered = false;
        foreach ($variants as $i => $variant) {
            try { $found = $this->fromWikipedia($variant, $location, $timeout, $waitOnRateLimit); $answered = true; if ($found) return $found; }
            catch (\Throwable $e) { $errors[] = $e; }
            if ($i === 0 || $thorough) {
                try { $found = $this->fromCommons($variant, $location, $minScore, $timeout, $waitOnRateLimit); $answered = true; if ($found) return $found; }
                catch (\Throwable $e) { $errors[] = $e; }
            }
        }
        if (!$answered && $errors) throw $errors[0];
        return null;
    }

    private function call(string $url, array $query, int $timeout, bool $wait): \Illuminate\Http\Client\Response
    {
        $send = fn () => Http::acceptJson()->withUserAgent('Angel-Demo/1.0 (place photo importer; demo project)')->timeout($timeout)->get($url, $query);
        $response = $send();
        if ($response->status() === 429 && $wait) { // chạy bằng lệnh: chờ theo Retry-After (tối đa 45 giây) rồi thử lại một lần
            sleep(min(45, max(1, (int) $response->header('retry-after') ?: 30)));
            $response = $send();
        }
        // Lỗi tạm (429/5xx) KHÔNG được coi là "không có ảnh": ném lỗi để nơi gọi không ghi nhớ kết quả sai.
        if (!$response->successful()) throw new \RuntimeException('HTTP '.$response->status().' từ '.parse_url($url, PHP_URL_HOST));
        return $response;
    }

    /** Ảnh đầu bài (đã được cộng đồng chọn) của bài Wikipedia tiếng Việt có tên trùng khớp với địa điểm. */
    private function fromWikipedia(string $variant, ?string $location, int $timeout, bool $wait): ?array
    {
        $r = $this->call('https://vi.wikipedia.org/w/api.php', ['action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrsearch' => trim($variant.' '.$location), 'gsrnamespace' => 0,
            'gsrlimit' => 5, 'prop' => 'pageimages|extracts', 'piprop' => 'thumbnail|name', 'pithumbsize' => 720, 'pilicense' => 'free',
            'exintro' => 1, 'explaintext' => 1, 'exchars' => 500, 'exlimit' => 5], $timeout, $wait);
        $place = self::norm((string) $location);
        $want = self::norm($variant);
        $best = null;
        foreach ((array) $r->json('query.pages', []) as $page) {
            $thumb = $page['thumbnail'] ?? null;
            $title = self::norm((string) ($page['title'] ?? ''));
            if (!$thumb || !self::wikimediaUrl((string) ($thumb['source'] ?? '')) || ($thumb['width'] ?? 0) < 400 || $title === '' || $want === '') continue;
            // Tên bài và tên địa điểm phải trùng hoặc chứa nhau, độ dài gần nhau (loại bài "Đà Lạt" khi tìm "Ga Đà Lạt").
            if (!(str_contains($title, $want) || str_contains($want, $title))) continue;
            // Phân biệt trùng tên (vd. nhà thơ "Hồ Xuân Hương" và hồ ở Đà Lạt): phần giới thiệu bài phải nhắc đúng địa phương.
            if ($place !== '' && !str_contains(self::norm($title.' '.($page['extract'] ?? '')), $place)) continue;
            $ratio = min(strlen($title), strlen($want)) / max(strlen($title), strlen($want));
            // Tên bài ngắn hơn tên địa điểm (vd. bài "Đà Lạt" cho "Ga Đà Lạt") chỉ nhận khi gần như trùng; tên bài dài hơn thì dễ tính hơn.
            $need = ($title !== $want && str_contains($want, $title)) ? 0.85 : 0.5;
            if ($ratio < $need || ($best && $ratio <= $best['score'])) continue;
            $file = (string) ($page['pageimage'] ?? '');
            $meta = $this->commonsMeta($file, $timeout);
            $best = ['url' => $thumb['source'], 'author' => $meta['author'] ?? 'Không rõ tác giả', 'license' => $meta['license'] ?? 'Chưa xác minh giấy phép',
                'source_url' => 'https://vi.wikipedia.org/wiki/'.rawurlencode(str_replace(' ', '_', (string) $page['title'])), 'source' => 'Wikipedia tiếng Việt (ảnh đầu bài)',
                'title' => (string) $page['title'], 'score' => round($ratio, 2)];
        }
        return $best;
    }

    /** Tra tác giả/giấy phép của một tệp trên Commons; lỗi thì trả rỗng (ảnh vẫn dùng được, ghi "chưa xác minh"). */
    private function commonsMeta(string $file, int $timeout): array
    {
        if ($file === '') return [];
        try {
            $r = $this->call('https://commons.wikimedia.org/w/api.php', ['action' => 'query', 'format' => 'json', 'titles' => 'File:'.$file, 'prop' => 'imageinfo',
                'iiprop' => 'extmetadata', 'iiextmetadatafilter' => 'Artist|LicenseShortName'], $timeout, false);
            $meta = array_values((array) $r->json('query.pages', []))[0]['imageinfo'][0]['extmetadata'] ?? [];
            return ['author' => trim(strip_tags($meta['Artist']['value'] ?? '')) ?: null, 'license' => trim(strip_tags($meta['LicenseShortName']['value'] ?? '')) ?: null];
        } catch (\Throwable) { return []; }
    }

    /** Tìm tệp trên Commons; chỉ nhận khi CỤM tên đầy đủ xuất hiện trong tên tệp/mô tả (không đếm chữ lẻ). */
    private function fromCommons(string $variant, ?string $location, float $minScore, int $timeout, bool $wait): ?array
    {
        $r = $this->call('https://commons.wikimedia.org/w/api.php', [
            'action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrnamespace' => 6, 'gsrlimit' => 8,
            'gsrsearch' => trim($variant.' '.$location), 'prop' => 'imageinfo', 'iiprop' => 'url|mime|size|extmetadata', 'iiurlwidth' => 720,
            'iiextmetadatafilter' => 'Artist|LicenseShortName|ImageDescription|ObjectName'], $timeout, $wait);
        $phrase = trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($variant))));
        $best = null;
        foreach ((array) $r->json('query.pages', []) as $page) {
            $info = $page['imageinfo'][0] ?? null;
            if (!$info || !isset(self::MIMES[$info['mime'] ?? '']) || ($info['thumbwidth'] ?? 0) < 400 || !self::wikimediaUrl((string) ($info['thumburl'] ?? ''))) continue;
            $meta = $info['extmetadata'] ?? [];
            $text = ' '.trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii(($page['title'] ?? '').' '.strip_tags($meta['ImageDescription']['value'] ?? '').' '.strip_tags($meta['ObjectName']['value'] ?? ''))))).' ';
            if ($phrase === '' || !str_contains($text, ' '.$phrase.' ')) continue;
            $score = 1.0;
            // Ưu tiên tệp có cụm tên ngay trong TÊN TỆP (ảnh chính chủ) hơn tệp chỉ nhắc tên trong mô tả.
            $inTitle = str_contains(' '.trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii((string) ($page['title'] ?? ''))))).' ', ' '.$phrase.' ');
            if ($best && ($best['in_title'] || !$inTitle)) continue;
            $best = ['in_title' => $inTitle,'url' => $info['thumburl'], 'author' => trim(strip_tags($meta['Artist']['value'] ?? '')) ?: 'Không rõ tác giả',
                'license' => trim(strip_tags($meta['LicenseShortName']['value'] ?? '')) ?: 'Chưa xác minh giấy phép',
                'source_url' => $info['descriptionurl'] ?? null, 'source' => 'Wikimedia Commons', 'title' => $page['title'] ?? '', 'score' => $score];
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
