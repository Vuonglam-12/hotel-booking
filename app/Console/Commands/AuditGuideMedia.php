<?php

namespace App\Console\Commands;

use App\Models\GuidePost;
use App\Services\ExperienceCatalogService;
use App\Support\ExperienceSchema;
use App\Support\GuideSchema;
use Illuminate\Console\Command;

/** Chỉ đọc: cẩm nang/trải nghiệm đã xuất bản có ảnh bìa (file thật) và gắn địa phương chưa. */
final class AuditGuideMedia extends Command
{
    protected $signature = 'guides:audit-media';
    protected $description = 'Kiểm tra ảnh bìa và địa phương của cẩm nang/trải nghiệm (không ghi gì).';

    public function handle(GuideSchema $guides, ExperienceSchema $experiences): int
    {
        if (!$guides->ready()) { $this->warn('Chưa có bảng Cẩm nang (chạy php artisan migrate).'); }
        else {
            $rows = GuidePost::with('location')->orderBy('id')->get();
            $this->info('Cẩm nang: '.$rows->count().' bài ('.$rows->where('status', 'published')->count().' đã xuất bản)');
            $missing = 0;
            foreach ($rows as $post) {
                $path = ltrim((string) $post->cover_path, '/');
                $cover = $path === '' ? 'KHÔNG CÓ' : (preg_match('#^https?://#i', $path) ? 'liên kết ngoài' : (is_file(public_path($path)) ? 'có file' : 'THIẾU FILE '.$path));
                if (str_starts_with($cover, 'KHÔNG') || str_starts_with($cover, 'THIẾU')) $missing++;
                $this->line(sprintf('  #%d [%s] %s · địa phương: %s · ảnh bìa: %s', $post->id, $post->status, mb_substr($post->title, 0, 50), $post->location?->name ?? 'CHƯA GÁN', $cover));
            }
            $this->comment("Thiếu ảnh bìa: {$missing}. Bài chưa gán địa phương sẽ không hiện khi lọc theo điểm đến ở Lịch trình AI.");
        }
        if ($experiences->ready()) {
            $items = app(ExperienceCatalogService::class)->publicQuery()->with('images')->get();
            $with = $items->filter(fn ($i) => $i->images->contains(fn ($img) => $img->source_note && is_file(public_path(ltrim((string) $img->image_url, '/')))))->count();
            $this->info("Trải nghiệm đã xuất bản: {$items->count()} (có ảnh kèm nguồn trích dẫn và file thật: {$with})");
        }
        return self::SUCCESS;
    }
}
