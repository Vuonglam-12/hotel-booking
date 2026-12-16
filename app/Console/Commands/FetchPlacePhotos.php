<?php

namespace App\Console\Commands;

use App\Services\Itinerary\PlacePhotoImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Gắn ảnh cho địa điểm nguồn Google Sheet chưa có ảnh. Mặc định chỉ liệt kê gợi ý; --apply mới tải ảnh và ghi bản ghi. */
final class FetchPlacePhotos extends Command
{
    protected $signature = 'itinerary:fetch-place-photos {--apply : Tải ảnh về và ghi vào place-photos.json} {--limit=60} {--min-score=0.6 : Độ khớp tên tối thiểu (0-1) khi tìm trên Wikimedia Commons}';
    protected $description = 'Tìm ảnh cho địa điểm Google Sheet chưa có ảnh (cần internet). Chỉ đọc bảng nguồn, không sửa Google Sheet.';

    public function handle(PlacePhotoImporter $importer): int
    {
        if (!Schema::hasTable('travel_source_place')) { $this->error('Chưa có bảng địa điểm nguồn (php artisan migrate / đồng bộ Sheet).'); return self::FAILURE; }
        $places = DB::table('travel_source_place as p')->join('location as l', 'l.id', '=', 'p.location_id')->where('p.is_enabled', true)
            ->orderBy('p.id')->get(['p.name', 'p.licensed_image_url', 'l.name as location']);
        $data = $importer->load();
        $todo = $places->filter(fn ($p) => !$importer->covered($data, $p->name))->take((int) $this->option('limit'));
        $this->info($places->count().' địa điểm nguồn; '.$todo->count().' chưa có ảnh sẽ được xử lý.');
        $added = 0;
        foreach ($todo as $place) {
            try { $candidate = $importer->find($place->name, $place->location, $place->licensed_image_url, (float) $this->option('min-score'), 15, true, true); usleep(700000); }
            catch (\Throwable $e) { $this->warn("• {$place->name}: không kết nối được kho ảnh ({$e->getMessage()})"); continue; }
            if (!$candidate) { $this->line("• {$place->name}: không có ảnh khớp, bỏ qua"); continue; }
            $this->line(sprintf('• %s → %s [%s, khớp %d%%, %s]', $place->name, $candidate['title'], $candidate['license'], $candidate['score'] * 100, $candidate['source']));
            if (!$this->option('apply')) continue;
            $record = $importer->store($candidate, $place->name);
            if (!$record) { $this->warn('   tải ảnh thất bại'); continue; }
            $data['places'][] = $record; $added++;
        }
        if ($this->option('apply') && $added) { $importer->save($data); $this->info("Đã thêm {$added} ảnh (bản sao lưu: place-photos.json.bak)."); }
        elseif (!$this->option('apply')) $this->comment('Đây là bản xem trước. Chạy lại với --apply để tải ảnh và ghi vào dự án.');
        return self::SUCCESS;
    }
}
