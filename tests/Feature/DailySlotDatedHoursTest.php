<?php

namespace Tests\Feature;

use App\Services\Itinerary\DailySlotPolicy;
use Illuminate\Foundation\Testing\TestCase;

/** Chứng minh nguyên nhân "ngày ít hoạt động": không chọn ngày thì địa điểm nghỉ một ngày trong tuần bị loại hoàn toàn. */
final class DailySlotDatedHoursTest extends TestCase
{
    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    private function closedOnMonday(): array
    {
        $weekly = [];
        foreach ([2, 3, 4, 5, 6, 7] as $iso) $weekly[(string) $iso] = ['state' => 'open', 'intervals' => [['start' => '08:00', 'end' => '17:00', 'end_day_offset' => 0]], 'quality' => 'reference'];
        $weekly['1'] = ['state' => 'closed', 'intervals' => []];
        return ['name' => 'Bảo tàng nghỉ thứ Hai', 'category' => 'Tham quan', 'opening_schedule' => ['version' => 1, 'timezone' => 'Asia/Ho_Chi_Minh', 'weekly' => $weekly, 'exceptions' => []], 'suggested_duration_minutes' => 90];
    }

    public function test_a_place_closed_one_weekday_is_dropped_without_a_start_date_but_used_with_one(): void
    {
        $policy = app(DailySlotPolicy::class);
        $place = $this->closedOnMonday();
        $tuesday = '2030-01-01'; // thứ Ba
        $this->assertSame('2030-01-01', date('Y-m-d', strtotime($tuesday)));
        $this->assertSame('2', date('N', strtotime($tuesday)));
        $undated = ['_provisional' => true, 'start_date' => $tuesday, 'end_date' => $tuesday];
        $dated = ['_provisional' => false, 'start_date' => $tuesday, 'end_date' => $tuesday];
        $this->assertNull($policy->start($place, $tuesday, 'morning', $undated));          // chưa biết ngày: phải mở cả 7 ngày
        $this->assertNotNull($policy->start($place, $tuesday, 'morning', $dated));         // biết là thứ Ba: dùng được
        $this->assertNull($policy->start($place, '2030-01-07', 'morning', ['_provisional' => false, 'start_date' => '2030-01-07', 'end_date' => '2030-01-07'])); // thứ Hai: đúng là đóng cửa
    }
}
