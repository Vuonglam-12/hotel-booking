<?php

namespace App\Services\Flights;

use Carbon\CarbonImmutable as Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FlightCatalog
{
    public function meta(): array
    {
        $countries = [];
        foreach (config('flights.airport_countries', []) as $code => $country) {
            foreach ($country['airports'] as $airport) $countries[$airport] = ['country_code' => $code, 'country_name' => $country['name']];
        }
        return ['airlines' => DB::table('flight_airlines')->orderBy('name')->get()->map(fn($airline) => AirlineBrand::decorate($airline)),
            'airports' => DB::table('flight_airports')->orderBy('code')->get()->map(fn($airport) => (object) array_merge((array) $airport, $countries[$airport->code] ?? ['country_code' => null, 'country_name' => null])),
            'api_configured' => config('flights.official_adapter') !== null];
    }

    public function catalog(string $kind, array $data, ?int $id = null): object
    {
        $table = $kind === 'airlines' ? 'flight_airlines' : 'flight_airports';
        $rules = ['code' => ['required', 'regex:'.($kind === 'airlines' ? '/^[A-Z0-9]{2,3}$/D' : '/^[A-Z]{3}$/D')], 'name' => 'required|string|max:'.($kind === 'airlines' ? '150' : '180')];
        $rules += $kind === 'airlines' ? ['website_url' => 'required|url|starts_with:https://|max:500', 'booking_url' => 'required|url|starts_with:https://|max:500']
            : ['city' => 'required|string|max:100', 'timezone' => 'required|timezone|max:80'];
        $row = Validator::make($data, $rules)->validate();
        if ($kind === 'airlines') foreach (['website_url', 'booking_url'] as $field) {
            $parts = parse_url($row[$field]);
            if (isset($parts['user']) || isset($parts['pass'])) FlightStore::fail($field, 'Không nhập thông tin đăng nhập trong URL.');
        }
        if (DB::table($table)->where('code', $row['code'])->when($id, fn($q) => $q->where('id', '!=', $id))->exists()) FlightStore::fail('code', 'Mã này đã có trong danh mục.');
        if ($id) {
            $old = DB::table($table)->find($id) ?? abort(404);
            $used = DB::table('flight_segments')->where($kind === 'airlines' ? ['airline_id' => $id] : fn($q) => $q->where('origin_id', $id)->orWhere('destination_id', $id))->exists();
            if ($used && $old->code !== $row['code']) FlightStore::fail('code', 'Mã đã gắn lịch bay; giữ nguyên để không làm sai liên kết/đơn cũ.');
            if ($kind === 'airports' && $old->timezone !== $row['timezone'] && DB::table('flight_segments')->where(fn($q) => $q->where('origin_id', $id)->orWhere('destination_id', $id))->exists()) FlightStore::fail('timezone', 'Sân bay đã có lịch bay; không đổi múi giờ của lịch đã lưu.');
            DB::table($table)->where('id', $id)->update($row + ['updated_at' => FlightStore::now()]);
        } else $id = DB::table($table)->insertGetId($row + ['created_at' => FlightStore::now(), 'updated_at' => FlightStore::now()]);
        return DB::table($table)->find($id);
    }

    public function normalize(array $data): array
    {
        $row = Validator::make($data, [
            'airline_id' => 'required|integer|exists:flight_airlines,id', 'origin_id' => 'required|integer|exists:flight_airports,id',
            'destination_id' => 'required|integer|different:origin_id|exists:flight_airports,id', 'flight_number' => ['required', 'regex:/^[A-Z0-9]{2,3}\s?\d{1,4}[A-Z]?$/D'],
            'departure_local' => 'required|string|max:40', 'arrival_local' => 'required|string|max:40',
            'departure_terminal' => 'nullable|string|max:30', 'arrival_terminal' => 'nullable|string|max:30',
            'source_url' => 'required|url|max:1000', 'checked_at' => 'required|date', 'status' => 'required|in:scheduled,cancelled',
            'demo_price' => 'nullable|integer|min:0|max:1000000000', 'demo_capacity' => 'required|integer|min:0|max:1000',
            'service_date' => 'nullable|date_format:Y-m-d',
        ])->validate();
        $airline = FlightStore::airline($row['airline_id']);
        $row['flight_number'] = str_replace(' ', '', $row['flight_number']);
        if (!str_starts_with($row['flight_number'], $airline->code)) FlightStore::fail('flight_number', 'Số hiệu phải bắt đầu bằng mã hãng đã chọn.');
        FlightStore::source($row['airline_id'], $row['source_url']);
        $checked = Clock::parse($row['checked_at'])->utc();
        if ($checked->greaterThan(FlightStore::now()->addMinutes(5))) FlightStore::fail('checked_at', 'Thời điểm kiểm tra không được nằm trong tương lai.');
        $departure = FlightStore::localUtc($row['departure_local'], FlightStore::airport($row['origin_id'])->timezone, 'departure_local');
        $arrival = FlightStore::localUtc($row['arrival_local'], FlightStore::airport($row['destination_id'])->timezone, 'arrival_local');
        if ($arrival <= $departure || $departure->diffInHours($arrival) > 48) FlightStore::fail('arrival_local', 'Giờ hạ cánh phải sau giờ cất cánh theo UTC, thời lượng không quá 48 giờ.');
        unset($row['departure_local'], $row['arrival_local']);
        $actualDate = $departure->setTimezone(FlightStore::airport($row['origin_id'])->timezone)->toDateString();
        $serviceDate = $row['service_date'] ?? $actualDate; unset($row['service_date']);
        return $row + ['flight_date' => $serviceDate, 'departure_date' => $actualDate, 'departure_at' => $departure->toDateTimeString(), 'arrival_at' => $arrival->toDateTimeString()];
    }

    public function save(array $data, ?int $id = null, ?int $adminId = null): array
    {
        $row = $this->normalize($data);
        $row['checked_at'] = Clock::parse($row['checked_at'])->utc()->toDateTimeString();
        $explicitServiceDate = $data['service_date'] ?? null;
        return FlightStore::atomic(function () use ($row, $id, $adminId, $explicitServiceDate) {
            $old = $id ? (DB::table('flight_segments')->find($id) ?? abort(404)) : null;
            if ($old) {
                if ($explicitServiceDate && $explicitServiceDate !== $old->flight_date) FlightStore::fail('service_date', 'Không đổi ngày lịch gốc của chuyến; chỉ cập nhật giờ bay thực tế mới.');
                $row['flight_date'] = $old->flight_date;
            }
            $duplicate = DB::table('flight_segments')->where('airline_id', $row['airline_id'])->where('flight_number', $row['flight_number'])->where('flight_date', $row['flight_date'])->where('origin_id', $row['origin_id'])->when($id, fn($q) => $q->where('id', '!=', $id))->exists();
            if ($duplicate) FlightStore::fail('flight_number', 'Chuyến này đã được nhập cho ngày và sân bay khởi hành đã chọn.');
            $affected = [];
            if ($id) {
                if ($row['demo_capacity'] < $old->demo_reserved) FlightStore::fail('demo_capacity', 'Số ghế không thể thấp hơn số ghế khách đang giữ hoặc đã mua.');
                if ($row['airline_id'] != $old->airline_id || $row['origin_id'] != $old->origin_id || $row['destination_id'] != $old->destination_id || $row['flight_number'] !== $old->flight_number) FlightStore::fail('flight_number', 'Khi sửa chuyến, giữ hãng, số hiệu và tuyến; chuyến khác phải thêm mới.');
                $changed = collect(['departure_at', 'arrival_at', 'departure_terminal', 'arrival_terminal', 'status'])->contains(fn($key) => ($row[$key] ?? null) != ($old->$key ?? null));
                $quoteChanged = $changed || ($row['demo_price'] ?? null) != $old->demo_price || $row['demo_capacity'] != $old->demo_capacity;
                DB::table('flight_segments')->where('id', $id)->update($row + ['revision' => $old->revision + ($quoteChanged ? 1 : 0), 'updated_at' => FlightStore::now()]);
                if ($changed) {
                    DB::table('flight_schedule_changes')->insert(['segment_id' => $id, 'admin_id' => $adminId, 'before' => FlightStore::json($old), 'after' => FlightStore::json($row), 'created_at' => FlightStore::now()]);
                    $ids = DB::table('flight_booking_legs')->where('segment_id', $id)->pluck('booking_id');
                    $affected = DB::table('flight_bookings')->whereIn('id', $ids)->whereIn('status', ['held', 'confirmed'])->pluck('reference')->all();
                    DB::table('flight_bookings')->whereIn('id', $ids)->whereIn('status', ['held', 'confirmed'])->update(['schedule_affected' => true]);
                    foreach (DB::table('flight_bookings')->whereIn('id', $ids)->where('status', 'held')->get() as $booking) app(FlightBooking::class)->releaseLocked($booking, 'cancelled');
                }
            } else $id = DB::table('flight_segments')->insertGetId($row + ['created_at' => FlightStore::now(), 'updated_at' => FlightStore::now()]);
            $this->check(['airline_id' => $row['airline_id'], 'origin_id' => $row['origin_id'], 'destination_id' => $row['destination_id'], 'flight_date' => $row['flight_date'], 'status' => 'checked', 'source_url' => $row['source_url'], 'checked_at' => $row['checked_at']], false);
            if ($row['departure_date'] !== $row['flight_date']) $this->check(['airline_id' => $row['airline_id'], 'origin_id' => $row['origin_id'], 'destination_id' => $row['destination_id'], 'flight_date' => $row['departure_date'], 'status' => 'checked', 'source_url' => $row['source_url'], 'checked_at' => $row['checked_at']], false);
            return ['segment' => DB::table('flight_segments')->find($id), 'affected_bookings' => $affected];
        });
    }

    public function check(array $data, bool $withLock = true): object
    {
        $row = Validator::make($data, ['airline_id' => 'required|integer|exists:flight_airlines,id', 'origin_id' => 'required|integer|exists:flight_airports,id', 'destination_id' => 'required|integer|different:origin_id|exists:flight_airports,id', 'flight_date' => 'required|date_format:Y-m-d', 'status' => 'required|in:checked,no_flights', 'source_url' => 'required|url|max:1000', 'checked_at' => 'required|date'])->validate();
        FlightStore::source($row['airline_id'], $row['source_url']);
        $row['checked_at'] = Clock::parse($row['checked_at'])->utc()->toDateTimeString();
        if (Clock::parse($row['checked_at'], 'UTC') > FlightStore::now()->addMinutes(5)) FlightStore::fail('checked_at', 'Thời điểm kiểm tra không được trong tương lai.');
        $write = function () use ($row) {
            $scope = collect($row)->only(['airline_id', 'origin_id', 'destination_id', 'flight_date'])->all();
            $flightScope = $scope; unset($flightScope['flight_date']); $flightScope['departure_date'] = $row['flight_date'];
            if ($row['status'] === 'no_flights' && DB::table('flight_segments')->where($flightScope)->where('status', 'scheduled')->exists()) FlightStore::fail('status', 'Vẫn có chuyến đang khai thác trong phạm vi này; cập nhật/hủy chuyến trước khi đánh dấu không có chuyến.');
            DB::table('flight_schedule_checks')->updateOrInsert($scope, $row);
            return DB::table('flight_schedule_checks')->where($scope)->first();
        };
        return $withLock ? FlightStore::atomic($write) : $write();
    }

    public function import(array $rows, ?int $adminId): array
    {
        if (!$rows || count($rows) > 500) FlightStore::fail('rows', 'Import từ 1 đến 500 dòng mỗi lần.');
        // Validate and commit the entire batch together; one bad/duplicate row rolls everything back.
        return FlightStore::atomic(function () use ($rows, $adminId) {
            $results = [];
            foreach ($rows as $index => $row) {
                if (!is_array($row)) FlightStore::fail('rows.'.($index + 1), 'Mỗi dòng import phải là một đối tượng dữ liệu.');
                try { $results[] = ($row['record_type'] ?? 'flight') === 'no_flights'
                    ? $this->check($row + ['status' => 'no_flights'], false) : $this->save($row, null, $adminId); }
                catch (\Illuminate\Validation\ValidationException $error) { FlightStore::fail('rows.'.($index + 1), 'Dòng '.($index + 1).': '.collect($error->errors())->flatten()->first()); }
            }
            return $results;
        });
    }

    public function itinerary(array $data): object
    {
        $row = Validator::make($data, ['name' => 'required|string|max:180', 'segment_ids' => 'required|array|min:2|max:4', 'segment_ids.*' => 'required|integer|distinct|exists:flight_segments,id'])->validate();
        return FlightStore::atomic(function () use ($row) {
            $legs = collect($row['segment_ids'])->map(fn($id) => DB::table('flight_segments')->find($id));
            app(FlightSearch::class)->validateLegs($legs->all(), true);
            $id = DB::table('flight_demo_itineraries')->insertGetId(['name' => $row['name'], 'active' => true, 'created_at' => FlightStore::now(), 'updated_at' => FlightStore::now()]);
            foreach ($legs as $position => $leg) DB::table('flight_itinerary_legs')->insert(['itinerary_id' => $id, 'segment_id' => $leg->id, 'position' => $position]);
            return DB::table('flight_demo_itineraries')->find($id);
        });
    }
}
