<?php

namespace App\Services\Flights;

use Carbon\CarbonImmutable as Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FlightSearch
{
    public static function demoCabins(): array
    {
        return config('flights.demo_cabins', ['Phổ thông']);
    }

    public function validateCabin(string $cabin): string
    {
        if (!in_array($cabin, self::demoCabins(), true)) FlightStore::fail('cabin', 'Hạng ghế này chưa được hỗ trợ đặt vé. Vui lòng chọn '.implode(', ', self::demoCabins()).'.');
        return $cabin;
    }

    public function validatePassengers(array $passengers, array $outbound): void
    {
        if (!array_is_list($passengers)) FlightStore::fail('passengers', 'Danh sách hành khách phải có thứ tự liên tiếp từ hành khách đầu tiên.');
        $minimums = config('flights.passenger_age_min', ['adults' => 12, 'children' => 2, 'infants' => 0]);
        if (!isset($minimums['adults'], $minimums['children'], $minimums['infants'])
            || !is_int($minimums['adults']) || !is_int($minimums['children']) || !is_int($minimums['infants'])
            || $minimums['infants'] < 0 || $minimums['children'] <= $minimums['infants'] || $minimums['adults'] <= $minimums['children']) {
            FlightStore::fail('passengers', 'Cấu hình nhóm tuổi chưa hợp lệ. Vui lòng liên hệ quản trị.');
        }
        // Compare calendar dates at the origin airport; using UTC midnight here avoids DST and birth-time assumptions.
        $departureDay = Clock::createFromFormat('!Y-m-d', substr($outbound['legs'][0]['departure_local'], 0, 10), 'UTC');
        $labels = ['adults' => 'người lớn', 'children' => 'trẻ em', 'infants' => 'em bé'];
        $seen = [];
        foreach ($passengers as $index => $passenger) {
            $birthDay = Clock::createFromFormat('!Y-m-d', $passenger['dob'], 'UTC');
            if ($birthDay > $departureDay) FlightStore::fail("passengers.{$index}.dob", 'Ngày sinh của hành khách '.($index + 1).' phải cùng ngày hoặc trước ngày khởi hành chiều đi.');
            $age = $birthDay->diffInYears($departureDay);
            $kind = $passenger['kind'];
            $matches = match ($kind) {
                'adults' => $age >= $minimums['adults'],
                'children' => $age >= $minimums['children'] && $age < $minimums['adults'],
                'infants' => $age >= $minimums['infants'] && $age < $minimums['children'],
                default => false,
            };
            if (!$matches) FlightStore::fail("passengers.{$index}.kind", 'Hành khách '.($index + 1).' không khớp độ tuổi của nhóm '.($labels[$kind] ?? $kind).'.');
            $name = mb_strtolower(trim(preg_replace('/[\s\p{Z}]+/u', ' ', $passenger['name'])), 'UTF-8');
            $identity = $name."\0".$passenger['dob'];
            if (isset($seen[$identity])) FlightStore::fail("passengers.{$index}.name", 'Hành khách '.($index + 1).' trùng họ tên và ngày sinh với hành khách '.$seen[$identity].'.');
            $seen[$identity] = $index + 1;
        }
    }

    public function guests(array $counts): array
    {
        $counts = Validator::make($counts, ['adults' => 'required|integer|min:1|max:9', 'children' => 'required|integer|min:0|max:8', 'infants' => 'required|integer|min:0|max:8'])->validate();
        $counts = array_map('intval', $counts);
        if (array_sum($counts) > config('flights.max_guests') || $counts['infants'] > $counts['adults']) FlightStore::fail('guests', 'Tối đa 9 khách, có ít nhất 1 người lớn và số em bé không vượt số người lớn.');
        return $counts;
    }

    public function segment(object $leg): array
    {
        $origin = FlightStore::airport($leg->origin_id); $destination = FlightStore::airport($leg->destination_id); $airline = FlightStore::airline($leg->airline_id);
        $departure = Clock::parse($leg->departure_at, 'UTC'); $arrival = Clock::parse($leg->arrival_at, 'UTC');
        return ['id' => $leg->id, 'flight_number' => $leg->flight_number, 'airline' => AirlineBrand::decorate(['id' => $airline->id, 'code' => $airline->code, 'name' => $airline->name]),
            'origin' => $origin, 'destination' => $destination, 'departure_utc' => $departure->toIso8601String(), 'arrival_utc' => $arrival->toIso8601String(),
            'departure_local' => $departure->setTimezone($origin->timezone)->toIso8601String(), 'arrival_local' => $arrival->setTimezone($destination->timezone)->toIso8601String(),
            'duration_minutes' => $departure->diffInMinutes($arrival), 'departure_terminal' => $leg->departure_terminal, 'arrival_terminal' => $leg->arrival_terminal,
            'status' => $leg->status, 'revision' => $leg->revision, 'source_url' => $leg->source_url, 'checked_at' => $leg->checked_at,
            'booking_url' => $airline->booking_url];
    }

    public function validateLegs(array $legs, bool $requireDemo = false): void
    {
        if (!$legs || count($legs) > 4) FlightStore::fail('itinerary', 'Hành trình phải có từ 1 đến 4 chặng.');
        $previous = null; $seen = [];
        foreach ($legs as $leg) {
            if (!$leg || $leg->status !== 'scheduled' || isset($seen[$leg->id])) FlightStore::fail('itinerary', 'Chặng bay đã hủy, bị trùng hoặc không tồn tại.');
            if ($requireDemo && ($leg->demo_price === null || $leg->demo_capacity < 1)) FlightStore::fail('itinerary', 'Tất cả chặng cần có giá vé và số ghế trước khi ghép.');
            if ($previous && ($previous->destination_id != $leg->origin_id || Clock::parse($previous->arrival_at, 'UTC') >= Clock::parse($leg->departure_at, 'UTC'))) FlightStore::fail('itinerary', 'Chặng nối tiếp phải cùng sân bay quá cảnh và cất cánh sau khi chặng trước hạ cánh.');
            $previous = $leg; $seen[$leg->id] = true;
        }
        if (Clock::parse($legs[0]->departure_at, 'UTC')->diffInHours(Clock::parse($previous->arrival_at, 'UTC')) > 72) FlightStore::fail('itinerary', 'Tổng thời gian hành trình không quá 72 giờ.');
    }

    public function resolve(string $key, array $guests, string $cabin = 'Phổ thông'): array
    {
        if (!preg_match('/^(s|i)_(\d+)$/D', $key, $match)) FlightStore::fail('itinerary', 'Hành trình không hợp lệ.');
        if ($match[1] === 's') $legs = [DB::table('flight_segments')->find($match[2])];
        else {
            $itinerary = DB::table('flight_demo_itineraries')->where('id', $match[2])->where('active', true)->first();
            if (!$itinerary) FlightStore::fail('itinerary', 'Hành trình này đã ngừng bán.');
            $legs = DB::table('flight_itinerary_legs')->where('itinerary_id', $itinerary->id)->orderBy('position')->pluck('segment_id')->map(fn($id) => DB::table('flight_segments')->find($id))->all();
        }
        $this->validateLegs($legs, $match[1] === 'i');
        $first = $legs[0]; $last = $legs[count($legs) - 1]; $count = array_sum($guests);
        $demo = in_array($cabin, self::demoCabins(), true) && collect($legs)->every(fn($leg) => $leg->demo_price !== null && $leg->demo_capacity > 0);
        $remaining = min(array_map(fn($leg) => max(0, $leg->demo_capacity - $leg->demo_reserved), $legs));
        $details = []; $previous = null;
        foreach ($legs as $leg) {
            $detail = $this->segment($leg);
            $detail['layover_before_minutes'] = $previous ? Clock::parse($previous->arrival_at, 'UTC')->diffInMinutes(Clock::parse($leg->departure_at, 'UTC')) : 0;
            $details[] = $detail; $previous = $leg;
        }
        return ['key' => $key, 'mode' => $demo ? 'demo' : 'schedule', 'label' => $match[1] === 'i' ? 'Chuyến nối do Angel ghép' : ($demo ? 'Đặt tại Angel' : 'Đặt tại hãng'),
            'origin_id' => $first->origin_id, 'destination_id' => $last->destination_id, 'flight_date' => $first->departure_date,
            'departure_utc' => $details[0]['departure_utc'], 'arrival_utc' => $details[count($details) - 1]['arrival_utc'],
            'duration_minutes' => Clock::parse($first->departure_at, 'UTC')->diffInMinutes(Clock::parse($last->arrival_at, 'UTC')),
            'stops' => count($legs) - 1, 'legs' => $details, 'price' => $demo ? array_sum(array_map(fn($leg) => (int) $leg->demo_price, $legs)) * $count : null,
            'demo_remaining' => $demo ? $remaining : null, 'bookable' => $demo && $remaining >= $count && Clock::parse($first->departure_at, 'UTC') > FlightStore::now(),
            'booking_url' => $details[0]['booking_url'], 'cabin' => $cabin, 'currency' => 'VND'];
    }

    public function direction(int $origin, int $destination, string $date, array $guests, ?int $airline = null, ?int $stops = null, string $sort = 'departure', string $cabin = 'Phổ thông'): array
    {
        $keys = DB::table('flight_segments')->where(['origin_id' => $origin, 'destination_id' => $destination, 'departure_date' => $date, 'status' => 'scheduled'])->pluck('id')->map(fn($id) => 's_'.$id)->all();
        foreach (DB::table('flight_demo_itineraries')->where('active', true)->pluck('id') as $id) {
            $legs = DB::table('flight_itinerary_legs')->where('itinerary_id', $id)->orderBy('position')->pluck('segment_id')->map(fn($sid) => DB::table('flight_segments')->find($sid));
            if ($legs->isNotEmpty() && $legs->first()?->origin_id == $origin && $legs->last()?->destination_id == $destination && $legs->first()?->departure_date === $date) $keys[] = 'i_'.$id;
        }
        $items = [];
        foreach ($keys as $key) {
            try { $offer = $this->resolve($key, $guests, $cabin); }
            catch (\Illuminate\Validation\ValidationException) { continue; }
            if (Clock::parse($offer['departure_utc']) <= FlightStore::now() || ($stops !== null && ($stops === 0 ? $offer['stops'] !== 0 : $offer['stops'] < 1))) continue;
            if ($airline && !collect($offer['legs'])->contains(fn($leg) => $leg['airline']['id'] == $airline)) continue;
            $items[] = $offer;
        }
        usort($items, fn($a, $b) => match ($sort) {
            'price' => [$a['price'] === null, $a['price'] ?? PHP_INT_MAX, $a['departure_utc']] <=> [$b['price'] === null, $b['price'] ?? PHP_INT_MAX, $b['departure_utc']],
            'duration' => [$a['duration_minutes'], $a['departure_utc']] <=> [$b['duration_minutes'], $b['departure_utc']],
            default => $a['departure_utc'] <=> $b['departure_utc'],
        });
        $checks = DB::table('flight_schedule_checks as c')->join('flight_airlines as a', 'a.id', '=', 'c.airline_id')->where(['c.origin_id' => $origin, 'c.destination_id' => $destination, 'c.flight_date' => $date])->when($airline, fn($q) => $q->where('c.airline_id', $airline))->select('c.*', 'a.name as airline_name')->get();
        return ['items' => $items, 'coverage' => $checks, 'state' => count($items) ? 'available' : ($checks->isEmpty() ? 'unresearched' : 'checked'),
            'message' => count($items) ? null : ($checks->isEmpty() ? 'Chưa có dữ liệu lịch bay' : 'Không có hành trình phù hợp với lựa chọn. Xem phạm vi hãng/ngày đã kiểm tra bên dưới.')];
    }

    public function search(array $data): array
    {
        $v = Validator::make($data, ['origin_id' => 'required|integer|exists:flight_airports,id', 'destination_id' => 'required|integer|different:origin_id|exists:flight_airports,id',
            'departure' => 'required|date_format:Y-m-d', 'return_date' => 'nullable|date_format:Y-m-d', 'journey_type' => 'required|in:one-way,round-trip',
            'airline_id' => 'nullable|integer|exists:flight_airlines,id', 'stops' => 'nullable|integer|in:0,1', 'sort' => 'nullable|in:price,duration,departure',
            'cabin' => 'nullable|string|max:40', 'adults' => 'required|integer', 'children' => 'required|integer', 'infants' => 'required|integer'])->validate();
        $guests = $this->guests($v);
        $cabin = $this->validateCabin($v['cabin'] ?? self::demoCabins()[0]);
        if ($v['journey_type'] === 'round-trip' && empty($v['return_date'])) FlightStore::fail('return_date', 'Chọn ngày về cho chuyến khứ hồi.');
        if ($v['departure'] < FlightStore::now()->setTimezone(FlightStore::airport($v['origin_id'])->timezone)->toDateString()) FlightStore::fail('departure', 'Ngày đi đã qua tại sân bay khởi hành.');
        if ($v['journey_type'] === 'round-trip' && $v['return_date'] < FlightStore::now()->setTimezone(FlightStore::airport($v['destination_id'])->timezone)->toDateString()) FlightStore::fail('return_date', 'Ngày về đã qua tại sân bay khởi hành chiều về.');
        $options = [$guests, !empty($v['airline_id']) ? (int) $v['airline_id'] : null, isset($v['stops']) ? (int) $v['stops'] : null, $v['sort'] ?? 'departure', $cabin];
        $out = $this->direction($v['origin_id'], $v['destination_id'], $v['departure'], ...$options);
        $back = $v['journey_type'] === 'round-trip' ? $this->direction($v['destination_id'], $v['origin_id'], $v['return_date'], ...$options) : null;
        $strip = [];
        for ($offset = -3; $offset <= 3; $offset++) {
            $date = Clock::parse($v['departure'], 'UTC')->addDays($offset)->toDateString();
            $day = $date === $v['departure'] ? $out : $this->direction($v['origin_id'], $v['destination_id'], $date, ...$options);
            $strip[] = ['date' => $date, 'state' => $day['state'], 'price' => collect($day['items'])->pluck('price')->filter(fn($price) => $price !== null)->min()];
        }
        return ['outbound' => $out, 'inbound' => $back, 'date_strip' => $strip, 'date_strip_label' => 'Giá cho tất cả hành khách, chỉ tính chiều đi.', 'guests' => $guests];
    }

    public function quote(array $keys, array $guests, string $cabin = 'Phổ thông', ?string $expiresAt = null): array
    {
        $this->validateCabin($cabin);
        if ($expiresAt === null) {
            $minutes = config('flights.quote_minutes', 10);
            if (!is_int($minutes) || $minutes < 1) FlightStore::fail('quote_expires_at', 'Thời hạn báo giá chưa được cấu hình hợp lệ.');
            $expiresAt = FlightStore::now()->addMinutes($minutes)->toIso8601String();
        } else {
            // Reproduce the originally signed quote at hold time; never extend its expiry by recomputing now + TTL.
            Validator::make(['quote_expires_at' => $expiresAt], ['quote_expires_at' => ['required', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|\+00:00)$/D']],
                ['quote_expires_at.*' => 'Thời hạn báo giá không hợp lệ. Vui lòng tìm lại chuyến bay.'])->validate();
            $expiresAt = Clock::parse($expiresAt)->utc()->toIso8601String();
        }
        if (count($keys) < 1 || count($keys) > 2 || count(array_unique($keys)) !== count($keys)) FlightStore::fail('itineraries', 'Chọn 1 chiều đi hoặc đủ 2 chiều khác nhau.');
        $offers = array_map(fn($key) => $this->resolve($key, $guests, $cabin), $keys);
        if (count($offers) === 2 && ($offers[0]['origin_id'] != $offers[1]['destination_id'] || $offers[0]['destination_id'] != $offers[1]['origin_id'] || Clock::parse($offers[1]['departure_utc']) <= Clock::parse($offers[0]['arrival_utc']))) FlightStore::fail('itineraries', 'Chiều về phải đảo tuyến và khởi hành sau giờ hạ cánh chiều đi theo UTC.');
        $ids = collect($offers)->flatMap(fn($offer) => array_column($offer['legs'], 'id'))->all();
        if (count($ids) !== count(array_unique($ids))) FlightStore::fail('itineraries', 'Hai chiều không được dùng trùng chặng.');
        foreach ($offers as $offer) if ($offer['mode'] !== 'demo' || !$offer['bookable']) FlightStore::fail('itineraries', 'Chuyến này chưa mở bán, đã khởi hành hoặc không còn đủ ghế.');
        $total = array_sum(array_column($offers, 'price'));
        $canonical = [$keys, $guests, $cabin, $total, collect($offers)->flatMap(fn($offer) => array_map(fn($leg) => [$leg['id'], $leg['revision'], $leg['departure_utc'], $leg['arrival_utc']], $offer['legs']))->all(), $expiresAt];
        return ['offers' => $offers, 'total' => $total, 'currency' => 'VND', 'expires_at' => $expiresAt, 'quote_hash' => hash_hmac('sha256', FlightStore::json($canonical), config('app.key'))];
    }
}
