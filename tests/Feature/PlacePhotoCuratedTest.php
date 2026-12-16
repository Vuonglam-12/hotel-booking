<?php

namespace Tests\Feature;

use App\Services\Itinerary\PlacePhoto;
use App\Services\Itinerary\PlannerPhotos;
use Illuminate\Foundation\Testing\TestCase;

final class PlacePhotoCuratedTest extends TestCase
{
    private string $file;

    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = sys_get_temp_dir().'/place-photos-'.bin2hex(random_bytes(4)).'.json';
        $image = fn ($u) => ['url' => $u, 'alt' => 'x', 'author' => 'Tác giả', 'source' => 'Wikimedia Commons', 'source_url' => 'https://commons.wikimedia.org/wiki/File:X.jpg', 'license' => 'CC BY-SA 4.0'];
        file_put_contents($this->file, json_encode(['places' => [
            ['names' => ['Đợi Một Người Cafe'], 'providers' => ['google_sheet'], 'image' => $image('/image/ai-places/sheet-only.jpg')],
            ['names' => ['Hồ Xuân Hương'], 'coordinates' => [108.4419, 11.9439], 'radius_metres' => 200, 'image' => $image('/image/ai-places/geo.jpg')],
        ]]));
        config(['itinerary-photos.path' => $this->file, 'services.geoapify.external_photos' => false]); // các test này chỉ kiểm bản ghi duyệt tay
    }

    protected function tearDown(): void { @unlink($this->file); parent::tearDown(); }

    public function test_sheet_rows_get_a_photo_only_from_a_reviewed_record_that_names_google_sheet(): void
    {
        $photos = app(PlacePhoto::class);
        $sheet = ['provider' => 'google_sheet', 'name' => 'Đợi Một Người Cafe – Yersin', 'coordinates' => null];
        $this->assertNull($photos->forPlace($sheet));                                         // tên chỉ gần giống: không suy đoán
        $sheet['name'] = 'Đợi một người cafe';
        $this->assertSame('/image/ai-places/sheet-only.jpg', $photos->forPlace($sheet)['url']); // khớp đúng tên (bỏ dấu/hoa thường)
        $this->assertNull($photos->forPlace(['provider' => 'google_sheet', 'name' => 'Quán khác']));
        // Bản ghi theo tọa độ cũ KHÔNG áp cho dòng Sheet, bản ghi riêng cho Sheet KHÔNG áp cho nguồn khác.
        $this->assertNull($photos->forPlace(['provider' => 'google_sheet', 'name' => 'Hồ Xuân Hương']));
        $this->assertNull($photos->known(['provider' => 'geoapify', 'name' => 'Đợi Một Người Cafe', 'coordinates' => [108.4, 11.9]]));
    }

    public function test_existing_coordinate_records_keep_working_for_other_providers(): void
    {
        $photos = app(PlacePhoto::class);
        $near = ['provider' => 'geoapify', 'name' => 'Hồ Xuân Hương', 'coordinates' => [108.4420, 11.9440]];
        $this->assertSame('/image/ai-places/geo.jpg', $photos->known($near)['url']);
        $this->assertNull($photos->known([...$near, 'coordinates' => [106.7, 10.77]]));          // xa quá bán kính
        $this->assertNull($photos->known([...$near, 'coordinates' => null]));                     // thiếu tọa độ: như cũ
    }

    public function test_photo_lookup_is_offered_only_for_sheet_rows_that_have_a_record(): void
    {
        $planner = app(PlannerPhotos::class);
        $this->assertTrue($planner->eligible(['provider' => 'google_sheet', 'name' => 'Đợi một người cafe']));
        $this->assertFalse($planner->eligible(['provider' => 'google_sheet', 'name' => 'Quán không có ảnh']));   // tắt tìm ảnh ngoài: không khung xám, không gọi thêm
        config(['services.geoapify.external_photos' => true]);
        $this->assertTrue($planner->eligible(['provider' => 'google_sheet', 'name' => 'Quán không có ảnh']));    // bật: được phép tự tìm
        $this->assertTrue($planner->eligible(['provider' => 'geoapify', 'name' => 'A', 'coordinates' => [1, 2]]));
        $this->assertFalse($planner->eligible(['provider' => 'geoapify', 'name' => 'A', 'coordinates' => null]));
    }

    public function test_every_committed_record_carries_attribution_and_an_existing_local_file(): void
    {
        config(['itinerary-photos.path' => null]);
        $records = json_decode(file_get_contents(resource_path('content/itinerary/place-photos.json')), true)['places'] ?? [];
        $this->assertNotEmpty($records);
        foreach ($records as $r) {
            $this->assertNotEmpty($r['names']);
            foreach (['url', 'author', 'license', 'source_url'] as $key) $this->assertNotEmpty($r['image'][$key] ?? null, 'missing '.$key);
            if (str_starts_with($r['image']['url'], '/')) $this->assertFileExists(public_path($r['image']['url']));
        }
    }
}
