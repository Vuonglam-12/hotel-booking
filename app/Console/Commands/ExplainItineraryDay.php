<?php

namespace App\Console\Commands;

use App\Services\Itinerary\DailySlotPolicy;
use App\Services\Itinerary\DestinationService;
use App\Services\Itinerary\PlaceAvailability;
use App\Services\Itinerary\TravelCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Http\Exceptions\HttpResponseException;

/** Chẩn đoán vì sao một ngày ít hoạt động: có bao nhiêu địa điểm đủ điều kiện cho từng khung giờ (so sánh có/không có ngày cụ thể). */
final class ExplainItineraryDay extends Command
{
    protected $signature = 'itinerary:explain-day {destination : Tên điểm đến, ví dụ "Đà Lạt"} {date? : Ngày YYYY-MM-DD (mặc định: ngày mai)}';
    protected $description = 'Đếm địa điểm đủ điều kiện cho từng khung giờ trong ngày (sáng/trưa/chiều/tối/khuya), có và không có ngày cụ thể.';

    public function handle(DestinationService $destinations, TravelCatalog $catalog, DailySlotPolicy $policy): int
    {
        try {
            $target = $destinations->resolve((string) $this->argument('destination'));
            $pool = $catalog->pool((int) $target['id']);
        } catch (HttpResponseException $e) {
            $body = json_decode($e->getResponse()->getContent(), true) ?: [];
            $this->error(($body['message'] ?? 'Không lấy được địa điểm.').' ['.($body['code'] ?? '?').']');
            return self::FAILURE;
        }
        $date = (string) ($this->argument('date') ?: CarbonImmutable::now('Asia/Ho_Chi_Minh')->addDay()->toDateString());
        $places = app(PlaceAvailability::class)->filter($pool['places'], $target['name']);
        $withSchedule = array_values(array_filter($places, fn ($p) => $policy->schedule($p)));
        $this->info(sprintf('%s: %d địa điểm sau khi lọc đóng cửa; %d có giờ mở cửa dùng được; %d bị loại vì thiếu giờ mở cửa.', $target['name'], count($places), count($withSchedule), count($places) - count($withSchedule)));
        foreach ([['Có ngày cụ thể '.$date, ['_provisional' => false, 'start_date' => $date, 'end_date' => $date]],
                  ['KHÔNG chọn ngày (phải mở cả 7 ngày)', ['_provisional' => true, 'start_date' => $date, 'end_date' => $date]]] as [$label, $data]) {
            $this->line("\n{$label}");
            foreach (DailySlotPolicy::SLOTS as $slot => $def) {
                $ok = array_values(array_filter($withSchedule, fn ($p) => $policy->start($p, $date, $slot, $data) !== null));
                $this->line(sprintf('  %-9s %3d địa điểm  %s', $def['label'], count($ok), $ok ? '· '.implode(', ', array_map(fn ($p) => mb_substr($p['name'], 0, 28), array_slice($ok, 0, 4))) : ''));
            }
        }
        $this->comment("\nNếu dòng 'KHÔNG chọn ngày' ít hơn nhiều so với 'Có ngày cụ thể', hãy chọn Ngày khởi hành khi tạo lịch.");
        return self::SUCCESS;
    }
}
