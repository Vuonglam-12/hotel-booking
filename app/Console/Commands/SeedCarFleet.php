<?php

namespace App\Console\Commands;

use App\Models\Location;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Nạp đội xe mẫu cho các thành phố đã có trong hệ thống (giá do người dùng cho phép đặt tự do, sửa trong Admin). Chạy lại không tạo trùng. */
final class SeedCarFleet extends Command
{
    protected $signature = 'cars:seed-fleet {--apply : Ghi vào cơ sở dữ liệu (mặc định chỉ liệt kê)}';
    protected $description = 'Nạp đội xe mẫu cho Thuê xe (Hà Nội, Hồ Chí Minh, Đà Nẵng, Đà Lạt, Phú Quốc, Nha Trang, Huế…).';

    private const MODELS = [
        ['Toyota Vios', 'Toyota', 'sedan', 5, 2, 'automatic', 'petrol', 650000, 450000, 2000000, 4, ['Điều hòa', 'Bluetooth', 'Camera lùi']],
        ['Kia Morning', 'Kia', 'economy', 4, 1, 'automatic', 'petrol', 480000, 450000, 1500000, 4, ['Điều hòa', 'Nhỏ gọn dễ đỗ']],
        ['Mazda CX-5', 'Mazda', 'suv', 5, 3, 'automatic', 'petrol', 1100000, 500000, 3000000, 3, ['Điều hòa', 'Camera 360', 'Cruise control']],
        ['Mitsubishi Xpander', 'Mitsubishi', 'mpv', 7, 3, 'automatic', 'petrol', 1050000, 500000, 3000000, 3, ['Điều hòa 2 dàn lạnh', '7 chỗ rộng', 'Cốp rộng']],
        ['Toyota Fortuner', 'Toyota', 'suv', 7, 4, 'automatic', 'diesel', 1500000, 550000, 4000000, 2, ['Dẫn động mạnh mẽ', 'Điều hòa', 'Phù hợp đường đèo']],
        ['Ford Transit 16 chỗ', 'Ford', 'van', 16, 8, 'manual', 'diesel', 1900000, 600000, 5000000, 2, ['Điều hòa', 'Ghế rộng', 'Cốp hành lý lớn']],
        ['VinFast VF 5 Plus', 'VinFast', 'economy', 5, 2, 'automatic', 'electric', 700000, 450000, 2000000, 3, ['Xe điện', 'Điều hòa', 'Nhỏ gọn đi phố']],
        ['VinFast VF e34', 'VinFast', 'suv', 5, 3, 'automatic', 'electric', 950000, 500000, 3000000, 3, ['Xe điện', 'Màn hình 10 inch', 'Camera lùi']],
        ['VinFast VF 8', 'VinFast', 'suv', 5, 3, 'automatic', 'electric', 1400000, 550000, 4000000, 2, ['Xe điện', 'Cruise control', 'Cốp rộng']],
        ['VinFast VF 9', 'VinFast', 'suv', 7, 4, 'automatic', 'electric', 2200000, 600000, 6000000, 2, ['Xe điện 7 chỗ', 'Ghế da', 'Không gian rộng']],
    ];
    private const CITIES = ['Hà Nội', 'Hồ Chí Minh', 'Đà Nẵng', 'Đà Lạt', 'Phú Quốc', 'Nha Trang', 'Huế'];

    public function handle(): int
    {
        if (!DB::getSchemaBuilder()->hasTable('car_vehicle')) { $this->error('Chưa có bảng car_vehicle (php artisan migrate).'); return self::FAILURE; }
        $added = 0;
        foreach (Location::all(['id', 'name']) as $location) {
            if (!in_array($location->name, self::CITIES, true)) continue;
            foreach (self::MODELS as [$name, $brand, $cat, $seats, $lug, $gear, $fuel, $price, $driver, $deposit, $qty, $features]) {
                if (DB::table('car_vehicle')->where('location_id', $location->id)->where('name', $name)->exists()) continue;
                $this->line(sprintf('+ %s · %s · %s ₫/ngày', $location->name, $name, number_format($price, 0, ',', '.')));
                if ($this->option('apply')) DB::table('car_vehicle')->insert(['location_id' => $location->id, 'name' => $name, 'brand' => $brand, 'category' => $cat, 'seats' => $seats,
                    'luggage' => $lug, 'transmission' => $gear, 'fuel' => $fuel, 'features' => json_encode($features, JSON_UNESCAPED_UNICODE), 'price_per_day' => $price,
                    'driver_price_per_day' => $driver, 'deposit' => $deposit, 'quantity' => $qty, 'status' => 'active']);
                $added++;
            }
        }
        $this->info($this->option('apply') ? "Đã thêm {$added} xe." : "Sẽ thêm {$added} xe. Chạy lại với --apply để ghi.");
        return self::SUCCESS;
    }
}
