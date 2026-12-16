<?php

namespace App\Console\Commands;

use App\Services\CatalogCompletionService;
use Illuminate\Console\Command;

final class CompleteHotelCatalog extends Command
{
    protected $signature = 'catalog:complete {--apply : Ghi vào database. Không có cờ này chỉ in kế hoạch, không ghi gì}';
    protected $description = 'Điền giá cơ bản còn trống, làm phòng sẵn sàng đặt, điền mô tả/địa chỉ còn trống và bật các khách sạn.';

    public function handle(CatalogCompletionService $service): int
    {
        if (!app()->environment(['local', 'testing'])) {
            $this->error('Lệnh này chỉ chạy ở môi trường local.');
            return self::FAILURE;
        }
        if (!$this->option('apply')) {
            $plan = $service->plan();
            $this->table(['Khách sạn', 'Loại phòng', 'Giá sẽ điền (₫/đêm)', 'Cơ sở'],
                array_map(fn ($r) => [$r['hotel'], $r['name'], number_format((float) $r['price'], 0, ',', '.'), $r['basis']], array_slice($plan['prices'], 0, 40)));
            if (count($plan['prices']) > 40) $this->line('… và '.(count($plan['prices']) - 40).' loại nữa.');
            $this->report($plan['summary'], $plan['gaps']);
            $this->warn('CHƯA GHI GÌ. Sao lưu database rồi chạy lại: php artisan catalog:complete --apply');
            return self::SUCCESS;
        }
        $result = $service->apply();
        $this->report($result['summary'], $result['gaps']);
        $this->info('Đã ghi. Chạy lại lệnh này sẽ không đổi thêm gì.');
        return self::SUCCESS;
    }

    private function report(array $summary, array $gaps): void
    {
        $labels = ['types_to_price' => 'Loại phòng được điền giá', 'rooms_made_bookable' => 'Phòng chuyển sang sẵn sàng đặt',
            'hotels_to_activate' => 'Khách sạn được bật', 'hotels_to_describe' => 'Khách sạn được điền mô tả',
            'hotels_to_fill_address' => 'Khách sạn được điền địa chỉ', 'hotels_changed' => 'Khách sạn đã cập nhật'];
        foreach ($summary as $key => $value) $this->line(sprintf('  %-36s %d', $labels[$key] ?? $key, $value));
        $this->line('Còn thiếu (lệnh không tự bịa):');
        $gapLabels = ['hotels_without_phone' => 'Khách sạn chưa có số điện thoại', 'hotels_without_email' => 'Khách sạn chưa có email',
            'types_without_managed_rooms' => 'Loại phòng chưa có phòng quản lý', 'rooms_without_price' => 'Phòng chưa có giá', 'types_without_price' => 'Loại phòng chưa có giá'];
        foreach ($gaps as $key => $value) $this->line(sprintf('  %-36s %d', $gapLabels[$key] ?? $key, $value));
    }
}
