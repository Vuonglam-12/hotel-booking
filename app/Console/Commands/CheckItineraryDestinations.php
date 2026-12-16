<?php

namespace App\Console\Commands;

use App\Services\Itinerary\DestinationService;
use App\Services\Itinerary\TravelCatalog;
use Illuminate\Console\Command;
use Illuminate\Http\Exceptions\HttpResponseException;

/** Chẩn đoán: mỗi điểm đến có tạo được lịch bằng AI không (nguồn địa điểm, ranh giới, số địa điểm). Không in khóa API. */
final class CheckItineraryDestinations extends Command
{
    protected $signature = 'itinerary:check-destinations {names?* : Tên điểm đến cần thử (thêm từ danh mục nếu chưa có); bỏ trống = các điểm đến đang bật} {--limit=15}';
    protected $description = 'Thử tìm địa điểm cho từng điểm đến để biết nơi nào lập lịch AI được (có gọi Geoapify, tốn một ít lượt gọi).';

    public function handle(DestinationService $destinations, TravelCatalog $catalog): int
    {
        $targets = [];
        foreach ((array) $this->argument('names') as $name) {
            try { $targets[] = $destinations->resolve($name); }
            catch (HttpResponseException $e) { $this->warn("• {$name}: không có trong danh mục du lịch"); }
        }
        if (!$this->argument('names')) $targets = array_slice($destinations->listing(null), 0, (int) $this->option('limit'));
        if (!$targets) { $this->warn('Không có điểm đến nào để thử.'); return self::SUCCESS; }
        $ok = 0;
        foreach ($targets as $t) {
            try {
                $pool = $catalog->pool((int) $t['id']);
                $region = $pool['region'] ?? [];
                $kind = ($region['provider'] ?? '') === 'google_sheet' ? 'Google Sheet' : ((($region['boundary']['kind'] ?? '') === 'search_area') ? 'Geoapify (vùng tìm gần đúng)' : 'Geoapify (ranh giới hành chính)');
                $this->info(sprintf('✔ %s: %d địa điểm · nguồn %s', $t['name'], count($pool['places'] ?? []), $kind));
                $ok++;
            } catch (HttpResponseException $e) {
                $body = json_decode($e->getResponse()->getContent(), true) ?: [];
                $this->error(sprintf('✘ %s: %s [%s]', $t['name'], $body['message'] ?? 'lỗi không rõ', $body['code'] ?? '?'));
                if (in_array($body['code'] ?? '', ['region_unverified', 'insufficient_places'], true)) $this->line('   → khách sẽ thấy "đang cập nhật" khi chọn điểm đến này.');
            } catch (\Throwable $e) {
                $this->error(sprintf('✘ %s: lỗi không mong đợi (%s)', $t['name'], class_basename($e)));
            }
            usleep(400000); // tránh dồn lượt gọi
        }
        $this->line("Tạo lịch được ở {$ok}/".count($targets).' điểm đến. Mã lỗi thường gặp: region_unverified (không khớp ranh giới hành chính), insufficient_places (ít địa điểm), geoapify_quota (hết hạn mức), geoapify_access_denied (khóa sai).');
        return self::SUCCESS;
    }
}
