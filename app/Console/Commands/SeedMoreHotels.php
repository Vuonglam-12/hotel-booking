<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Bổ sung khách sạn demo cho các mục "Những ngôi nhà ở …" trên trang chủ (ảnh dùng lại bộ ảnh demo có sẵn, như HotelBookingSeeder). */
final class SeedMoreHotels extends Command
{
    protected $signature = 'hotels:seed-more {--apply : ghi vào database (mặc định chỉ liệt kê)}';
    protected $description = 'Thêm khách sạn demo (phòng, tiện nghi, ảnh) cho mỗi thành phố đã có; chạy lại không tạo trùng.';

    // [thành phố, tên, địa chỉ, lat, lng, sao, mô tả, đánh giá]
    private const HOTELS = [
        ['Hà Nội', 'Silk Path Grand Hanoi', '6 Chân Cầm, Hoàn Kiếm, Hà Nội', 21.0299, 105.8498, 4, 'Khách sạn 4 sao ngay phố cổ, gần Hồ Gươm, phòng thoáng và bữa sáng đa dạng.', 4.6],
        ['Hà Nội', 'Apricot Hotel', '136 Hàng Trống, Hoàn Kiếm, Hà Nội', 21.0289, 105.8512, 5, 'Khách sạn 5 sao nhìn ra Hồ Hoàn Kiếm với bộ sưu tập tranh nghệ thuật.', 4.8],
        ['Hà Nội', 'Hanoi Daewoo Hotel', '360 Kim Mã, Ba Đình, Hà Nội', 21.0316, 105.8163, 5, 'Tổ hợp khách sạn quốc tế với hồ bơi ngoài trời, spa và nhiều nhà hàng.', 4.5],
        ['Hồ Chí Minh', 'Sofitel Saigon Plaza', '17 Lê Duẩn, Quận 1, Hồ Chí Minh', 10.7826, 106.7040, 5, 'Khách sạn 5 sao sát Thảo Cầm Viên và Dinh Độc Lập, hồ bơi trên cao.', 4.7],
        ['Hồ Chí Minh', 'Hotel Des Arts Saigon', '76-78 Nguyễn Thị Minh Khai, Quận 3, Hồ Chí Minh', 10.7765, 106.6912, 5, 'Khách sạn boutique mang phong cách nghệ thuật với quầy bar trên sân thượng.', 4.6],
        ['Hồ Chí Minh', 'Silverland Jolie Hotel', '4 Thi Sách, Quận 1, Hồ Chí Minh', 10.7745, 106.7040, 4, 'Khách sạn 4 sao gần phố đi bộ Nguyễn Huệ, phòng sạch sẽ, giá dễ chịu.', 4.4],
        ['Đà Nẵng', 'Novotel Danang Premier Han River', '36 Bạch Đằng, Hải Châu, Đà Nẵng', 16.0716, 108.2243, 5, 'Khách sạn bên sông Hàn, tầng thượng ngắm cầu Rồng và trung tâm thành phố.', 4.7],
        ['Đà Nẵng', 'Mường Thanh Luxury Đà Nẵng', '270 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng', 16.0617, 108.2468, 5, 'Khách sạn sát biển Mỹ Khê, phòng hướng biển và hồ bơi vô cực.', 4.5],
        ['Đà Nẵng', 'Sala Danang Beach Hotel', '36-38 Lê Quang Đạo, Ngũ Hành Sơn, Đà Nẵng', 16.0453, 108.2481, 4, 'Khách sạn 4 sao cách biển vài bước chân, phù hợp gia đình.', 4.4],
        ['Phú Quốc', 'Salinda Resort Phu Quoc Island', 'Cửa Lấp, Dương Tơ, Phú Quốc', 10.2127, 103.9582, 5, 'Resort ven biển với hồ bơi lớn, spa và nhà hàng hải sản tươi sống.', 4.6],
        ['Phú Quốc', 'Sol by Meliá Phu Quoc', 'Bãi Trường, Dương Tơ, Phú Quốc', 10.1915, 103.9615, 4, 'Resort gia đình bên bãi Trường với khu vui chơi trẻ em và hồ bơi.', 4.4],
        ['Phú Quốc', 'Mercury Phu Quoc Resort & Villas', 'Bãi Trường, Dương Tơ, Phú Quốc', 10.1640, 103.9690, 5, 'Resort 5 sao với biệt thự riêng, bãi biển yên tĩnh phía nam đảo.', 4.5],
        ['Nha Trang', 'InterContinental Nha Trang', '32-34 Trần Phú, Nha Trang', 12.2461, 109.1964, 5, 'Khách sạn 5 sao mặt biển Trần Phú, phòng nhìn vịnh Nha Trang.', 4.7],
        ['Nha Trang', 'Havana Nha Trang Hotel', '38 Trần Phú, Nha Trang', 12.2446, 109.1965, 5, 'Khách sạn cao tầng với hồ bơi vô cực và quầy bar nhìn toàn cảnh vịnh.', 4.6],
        ['Nha Trang', 'Merperle Hon Tam Resort', 'Đảo Hòn Tằm, Nha Trang', 12.1919, 109.2395, 4, 'Resort trên đảo riêng, bãi tắm trong xanh, đi cano từ đất liền.', 4.3],
        ['Hội An', 'Hoi An Historic Hotel', '10 Trần Hưng Đạo, Hội An', 15.8793, 108.3280, 4, 'Khách sạn có hồ bơi yên tĩnh, cách phố cổ Hội An vài phút đi bộ.', 4.5],
        ['Hội An', 'Allegro Hoi An Little Luxury', '30 Trần Hưng Đạo, Hội An', 15.8776, 108.3297, 5, 'Khách sạn sang trọng nhỏ xinh gần chợ Hội An với spa và bữa sáng ngon.', 4.7],
        ['Hội An', 'Little Riverside Hoi An', '09 Phan Bội Châu, Hội An', 15.8809, 108.3291, 4, 'Khách sạn bên sông Hoài, phòng ấm cúng, đi bộ ra phố cổ.', 4.4],
        ['Đà Lạt', 'Ladalat Hotel', '106 Mai Anh Đào, Đà Lạt', 11.9446, 108.4478, 4, 'Khách sạn nhìn ra hồ Xuân Hương, phòng ấm áp, bữa sáng kiểu Đà Lạt.', 4.5],
        ['Đà Lạt', 'Terracotta Hotel & Resort Dalat', 'Khu du lịch Thung lũng Tình Yêu, Đà Lạt', 11.9772, 108.4512, 4, 'Resort giữa rừng thông với hồ bơi nước nóng và khu vườn rộng.', 4.4],
        ['Đà Lạt', 'Tulip Hotel Dalat', '8 Hồ Tùng Mậu, Đà Lạt', 11.9406, 108.4393, 3, 'Khách sạn gọn gàng gần chợ Đà Lạt, phù hợp du khách tự túc.', 4.2],
        ['Huế', 'Imperial Hotel Hue', '8 Hùng Vương, Phú Nhuận, Huế', 16.4627, 107.5895, 5, 'Khách sạn 5 sao bên sông Hương, gần Đại Nội và phố đi bộ.', 4.6],
        ['Huế', 'Saigon Morin Hotel', '30 Lê Lợi, Phú Hội, Huế', 16.4609, 107.5911, 4, 'Khách sạn di sản hơn 120 năm tuổi bên bờ sông Hương.', 4.5],
        ['Huế', 'Eco Hue Hotel', '15 Lý Thường Kiệt, Huế', 16.4650, 107.5931, 3, 'Khách sạn 3 sao nhỏ gọn, giá hợp lý, gần trung tâm.', 4.2],
    ];

    public function handle(): int
    {
        $db = DB::connection();
        $now = now();
        $loc = $db->table('location')->pluck('id', 'name');
        $types = $db->table('room_type')->orderBy('id')->get(['id', 'base_price', 'capacity']);
        $images = collect(glob(public_path('image/img_hotel/*.{jpg,jpeg,png,webp}'), GLOB_BRACE))->map(fn ($f) => 'image/img_hotel/'.basename($f))->sort(SORT_NATURAL)->values();
        $added = 0;
        foreach (self::HOTELS as $i => [$city, $name, $address, $lat, $lng, $star, $desc, $rating]) {
            if (!isset($loc[$city])) { $this->warn("Bỏ qua {$name}: chưa có thành phố {$city}."); continue; }
            if ($db->table('hotel')->where('name', $name)->exists()) continue;
            $this->line("+ {$city} · {$name} ({$star}★)");
            $added++;
            if (!$this->option('apply')) continue;
            $db->transaction(function () use ($db, $loc, $types, $images, $i, $city, $name, $address, $lat, $lng, $star, $desc, $rating, $now) {
                $id = $db->table('hotel')->insertGetId(['location_id' => $loc[$city], 'name' => $name, 'address' => $address, 'latitude' => $lat, 'longitude' => $lng, 'star_rating' => $star,
                    'description' => $desc, 'check_in_time' => '14:00:00', 'check_out_time' => '12:00:00', 'status' => 'active', 'avg_rating' => $rating, 'created_at' => $now]);
                if ($images->isNotEmpty()) $db->table('hotel_image')->insert(['hotel_id' => $id, 'image_url' => $images[($i + 5) % $images->count()], 'is_primary' => true]);
                $amenities = $star >= 5 ? ['wifi', 'pool', 'gym', 'spa', 'parking', 'restaurant', 'bar', 'breakfast', 'room_service', 'airport_shuttle'] : ($star == 4 ? ['wifi', 'pool', 'parking', 'restaurant', 'breakfast', 'room_service'] : ['wifi', 'parking', 'breakfast']);
                foreach ($amenities as $a) $db->table('hotel_amenity')->insert(['hotel_id' => $id, 'amenity' => $a, 'icon' => $a.'.svg']);
                $mult = [3 => .8, 4 => 1, 5 => 1.35][$star] ?? 1;
                foreach ($types->take(5) as $k => $type) {
                    $price = (int) (round(((float) $type->base_price) * $mult / 10000) * 10000);
                    $qty = [3, 2, 2, 1, 1][$k] ?? 1;
                    $img = $db->table('room_image as ri')->join('room as r', 'r.id', '=', 'ri.room_id')->where('r.room_type_id', $type->id)->value('ri.image_url');
                    for ($n = 1; $n <= $qty; $n++) {
                        $roomId = $db->table('room')->insertGetId(['hotel_id' => $id, 'room_type_id' => $type->id, 'room_number' => ($k + 1).str_pad((string) $n, 2, '0', STR_PAD_LEFT), 'floor' => $k + 1,
                            'price' => $price, 'capacity' => $type->capacity, 'status' => 'available', 'created_at' => $now]);
                        if ($img) $db->table('room_image')->insert(['room_id' => $roomId, 'image_url' => $img, 'is_primary' => true]);
                    }
                }
            });
        }
        // Trang Ưu đãi: gán đợt giảm giá cho khoảng một nửa số khách sạn trong danh sách (chưa có đợt giảm nào).
        if (Schema::hasTable('hotel_sale')) {
            $percents = [10, 15, 20, 25, 12, 18];
            $sales = 0;
            foreach (array_values(self::HOTELS) as $i => $row) {
                if ($i % 2) continue;
                $id = $db->table('hotel')->where('name', $row[1])->value('id');
                if (!$id || $db->table('hotel_sale')->where('hotel_id', $id)->exists()) continue;
                $this->line("% Giảm giá {$row[1]}: -".$percents[$i / 2 % 6].'%');
                $sales++;
                if ($this->option('apply')) $db->table('hotel_sale')->insert(['hotel_id' => $id, 'percent' => $percents[$i / 2 % 6], 'starts_on' => now()->toDateString(), 'ends_on' => '2027-03-31', 'created_at' => $now, 'updated_at' => $now]);
            }
            $this->line("Đợt giảm giá mới: {$sales}.");
        }
        $this->info($this->option('apply') ? "Đã thêm {$added} khách sạn." : "Sẽ thêm {$added} khách sạn. Chạy lại với --apply để ghi.");
        if ($this->option('apply') && $added) $this->line('Gợi ý: php artisan catalog:complete --apply để chuẩn hóa giá/phòng theo catalog (nếu bạn đang dùng).');
        return self::SUCCESS;
    }
}
