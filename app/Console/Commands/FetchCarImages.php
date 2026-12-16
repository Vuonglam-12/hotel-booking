<?php

namespace App\Console\Commands;

use App\Services\Itinerary\PlacePhotoImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Tìm ảnh xe (Wikipedia/Commons) theo tên mẫu xe, lưu vào public/image/cars và gán car_vehicle.image_url. Chạy trên máy có mạng thường. */
final class FetchCarImages extends Command
{
    protected $signature = 'cars:fetch-images {--apply : ghi ảnh + cập nhật DB (mặc định chỉ xem trước)} {--all : làm lại cả xe đã có ảnh}';
    protected $description = 'Tìm và tải ảnh cho các mẫu xe thuê chưa có ảnh (nguồn Wikipedia/Wikimedia Commons, có ghi tác giả/giấy phép).';

    public function handle(PlacePhotoImporter $importer): int
    {
        if (!DB::getSchemaBuilder()->hasTable('car_vehicle')) { $this->error('Chưa có bảng car_vehicle.'); return self::FAILURE; }
        $names = DB::table('car_vehicle')->when(!$this->option('all'), fn ($q) => $q->where(fn ($w) => $w->whereNull('image_url')->orWhere('image_url', '')))->distinct()->pluck('name');
        $creditsPath = resource_path('content/cars/image-credits.json');
        $credits = is_file($creditsPath) ? (json_decode((string) file_get_contents($creditsPath), true) ?: []) : [];
        $dir = public_path('image/cars');
        config(['itinerary-photos.dir' => $dir]);
        $ok = 0;
        foreach ($names as $name) {
            $query = trim(preg_replace('/\s+(\d+\s*chỗ|Plus|Eco|Premium)$/iu', '', $name));
            try { $found = $importer->find($query, null, null, 0.6, 20, true, true); }
            catch (\Throwable $e) { $this->warn("! {$name}: lỗi mạng/giới hạn ({$e->getMessage()}) — chạy lại sau."); continue; }
            if (!$found) { $this->line("- {$name}: chưa tìm thấy ảnh khớp"); continue; }
            $this->line(sprintf('+ %s ← "%s" (%s, %s)', $name, $found['title'], $found['source'], $found['license']));
            if (!$this->option('apply')) { $ok++; continue; }
            $record = $importer->store($found, $query);
            if (!$record) { $this->warn("! {$name}: tải ảnh thất bại hoặc ảnh quá nhỏ/nặng"); continue; }
            $url = '/image/cars/'.basename($record['image']['url']);
            DB::table('car_vehicle')->where('name', $name)->update(['image_url' => $url]);
            $credits[$name] = ['url' => $url] + array_intersect_key($record['image'], array_flip(['author', 'source', 'source_url', 'license']));
            $ok++;
        }
        if ($this->option('apply') && $credits) {
            if (!is_dir(dirname($creditsPath))) mkdir(dirname($creditsPath), 0775, true);
            file_put_contents($creditsPath, json_encode($credits, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
        }
        $this->info(($this->option('apply') ? 'Đã gán ảnh cho ' : 'Có thể gán ảnh cho ').$ok.'/'.count($names).' mẫu xe.'.($this->option('apply') ? '' : ' Chạy lại với --apply để ghi.'));
        return self::SUCCESS;
    }
}
