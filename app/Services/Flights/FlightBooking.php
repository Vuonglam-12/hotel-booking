<?php

namespace App\Services\Flights;

use Carbon\CarbonImmutable as Clock;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class FlightBooking
{
    public function releaseLocked(object $booking, string $status): void
    {
        if ($booking->status !== 'held') return;
        foreach (DB::table('flight_booking_legs')->where('booking_id', $booking->id)->pluck('segment_id') as $id) {
            $segment = DB::table('flight_segments')->find($id);
            if ($segment->demo_reserved < $booking->seat_count) throw new \RuntimeException('Flight inventory accounting mismatch.');
            DB::table('flight_segments')->where('id', $id)->decrement('demo_reserved', $booking->seat_count);
        }
        DB::table('flight_bookings')->where('id', $booking->id)->update(['status' => $status, 'updated_at' => FlightStore::now()]);
    }

    public function expireLocked(): int
    {
        $count = 0;
        foreach (DB::table('flight_bookings')->where('status', 'held')->where('expires_at', '<=', FlightStore::now())->get() as $booking) { $this->releaseLocked($booking, 'expired'); $count++; }
        return $count;
    }
    public function expire(): int { return FlightStore::atomic(fn() => $this->expireLocked()); }

    public function hold(int $customerId, array $data): array
    {
        $v = Validator::make($data, ['request_id' => 'required|uuid', 'quote_hash' => 'required|string|size:64', 'itineraries' => 'required|array|min:1|max:2', 'itineraries.*' => 'required|string|max:30',
            'quote_expires_at' => ['required', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|\+00:00)$/D'],
            'journey_type' => 'required|in:one-way,round-trip',
            'cabin' => 'required|string|max:40', 'adults' => 'required|integer', 'children' => 'required|integer', 'infants' => 'required|integer',
            'passengers' => 'required|array|min:1|max:9', 'passengers.*.name' => 'required|string|min:2|max:120', 'passengers.*.kind' => 'required|in:adults,children,infants', 'passengers.*.dob' => 'required|date_format:Y-m-d|before_or_equal:today',
            'contact_email' => 'required|email|max:150', 'contact_phone' => ['required', 'regex:/^[+0-9 ()-]{8,25}$/D']],
            ['quote_expires_at.*' => 'Báo giá thiếu thời hạn hoặc không hợp lệ. Vui lòng tìm lại chuyến bay.'])->validate();
        $search = app(FlightSearch::class); $guests = $search->guests($v);
        $search->validateCabin($v['cabin']);
        if (count($v['itineraries']) !== ($v['journey_type'] === 'round-trip' ? 2 : 1)) FlightStore::fail('itineraries', 'Chọn đủ cả hai chiều cho khứ hồi, hoặc một hành trình cho một chiều.');
        if (count($v['passengers']) !== array_sum($guests)) FlightStore::fail('passengers', 'Nhập đủ thông tin cho toàn bộ số khách.');
        foreach ($guests as $kind => $count) if (collect($v['passengers'])->where('kind', $kind)->count() !== $count) FlightStore::fail('passengers', 'Nhóm người lớn/trẻ em/em bé không khớp số khách đã chọn.');
        $hash = hash('sha256', FlightStore::json($v));
        $this->expire();
        return FlightStore::atomic(function () use ($customerId, $v, $guests, $search, $hash) {
            // Keep the existing module lock order, then lock the actual Customer table before count + insert.
            if (!DB::table('customer')->where('id', $customerId)->lockForUpdate()->first()) FlightStore::fail('customer_id', 'Không tìm thấy tài khoản khách hàng. Vui lòng đăng nhập lại.');
            $existing = DB::table('flight_bookings')->where(['customer_id' => $customerId, 'request_id' => $v['request_id']])->first();
            if ($existing) {
                if (!hash_equals($existing->request_hash, $hash)) abort(409, 'Mã yêu cầu đã được dùng cho thông tin khác.');
                return ['booking' => $this->detail($existing->id, $customerId), 'replayed' => true];
            }
            $quote = $search->quote($v['itineraries'], $guests, $v['cabin'], $v['quote_expires_at']);
            if (!hash_equals($quote['quote_hash'], $v['quote_hash'])) return ['price_changed' => true, 'message' => 'Giá hoặc lịch bay đã thay đổi. Xem và xác nhận lại báo giá trước khi giữ chỗ.', 'quote' => $search->quote($v['itineraries'], $guests, $v['cabin'])];
            if (Clock::parse($quote['expires_at'])->lessThanOrEqualTo(FlightStore::now())) return ['price_changed' => true, 'quote_expired' => true, 'message' => 'Báo giá đã hết hạn. Vui lòng tìm lại chuyến bay để lấy báo giá mới.'];
            $search->validatePassengers($v['passengers'], $quote['offers'][0]);
            if (DB::table('flight_bookings')->where('customer_id', $customerId)->where('status', 'held')->count() >= 3) FlightStore::fail('booking', 'Bạn đang có 3 đơn vé giữ chỗ. Hoàn tất hoặc hủy đơn trước khi đặt thêm.');
            $expires = FlightStore::now()->addMinutes(SiteSettings::holdMinutes());
            $id = DB::table('flight_bookings')->insertGetId(['reference' => 'FL'.strtoupper(Str::random(12)), 'customer_id' => $customerId, 'request_id' => $v['request_id'], 'request_hash' => $hash,
                'status' => 'held', 'payment_status' => 'pending', 'total' => $quote['total'], 'seat_count' => array_sum($guests), 'passengers' => FlightStore::json($v['passengers']), 'guest_counts' => FlightStore::json($guests),
                'contact_email' => $v['contact_email'], 'contact_phone' => $v['contact_phone'], 'expires_at' => $expires, 'created_at' => FlightStore::now(), 'updated_at' => FlightStore::now()]);
            foreach ($quote['offers'] as $direction => $offer) foreach ($offer['legs'] as $position => $leg) {
                // The gate covers all legs and both directions; a failure rolls back every reservation.
                $updated = DB::table('flight_segments')->where('id', $leg['id'])->whereRaw('demo_capacity - demo_reserved >= ?', [array_sum($guests)])->increment('demo_reserved', array_sum($guests));
                if ($updated !== 1) FlightStore::fail('seats', 'Một chặng không còn đủ chỗ. Chưa giữ chặng nào; vui lòng tìm lại.');
                DB::table('flight_booking_legs')->insert(['booking_id' => $id, 'segment_id' => $leg['id'], 'direction' => $direction === 0 ? 'outbound' : 'inbound', 'position' => $position, 'snapshot' => FlightStore::json($leg)]);
            }
            DB::table('flight_payments')->insert(['booking_id' => $id, 'method' => 'bank_transfer', 'status' => 'pending', 'amount' => $quote['total'], 'created_at' => FlightStore::now(), 'updated_at' => FlightStore::now()]);
            return ['booking' => $this->detail($id, $customerId), 'replayed' => false];
        });
    }

    public function detail(int $id, ?int $customerId = null): array
    {
        $booking = DB::table('flight_bookings')->where('id', $id)->when($customerId !== null, fn($q) => $q->where('customer_id', $customerId))->first() ?? abort(404, 'Không tìm thấy đơn vé.');
        $row = (array) $booking; unset($row['request_hash'], $row['request_id']);
        $row['passengers'] = FlightStore::decode($booking->passengers); $row['guest_counts'] = FlightStore::decode($booking->guest_counts);
        $row['expires_at'] = Clock::parse($booking->expires_at, 'UTC')->toIso8601String();
        $row['legs'] = DB::table('flight_booking_legs')->where('booking_id', $id)->orderBy('direction', 'desc')->orderBy('position')->get()->map(function ($leg) {
            $current = DB::table('flight_segments')->find($leg->segment_id);
            $snapshot = FlightStore::decode($leg->snapshot);
            if (isset($snapshot['airline'])) $snapshot['airline'] = AirlineBrand::decorate($snapshot['airline']);
            return ['direction' => $leg->direction, 'position' => $leg->position, 'snapshot' => $snapshot, 'current' => app(FlightSearch::class)->segment($current)];
        })->all();
        $row['payment'] = DB::table('flight_payments')->where('booking_id', $id)->select('status', 'method', 'amount', 'paid_at')->first();
        $row['expired_now'] = $booking->status === 'held' && Clock::parse($booking->expires_at, 'UTC') <= FlightStore::now();
        return $row;
    }

    public function pay(int $id, int $customerId, string $eventId): array
    {
        Validator::make(['event_id' => $eventId], ['event_id' => 'required|uuid'])->validate();
        $this->expire();
        $result = FlightStore::atomic(function () use ($id, $customerId, $eventId) {
            $booking = DB::table('flight_bookings')->where(['id' => $id, 'customer_id' => $customerId])->first() ?? abort(404);
            if ($booking->status === 'held' && Clock::parse($booking->expires_at, 'UTC') <= FlightStore::now()) { $this->releaseLocked($booking, 'expired'); return ['expired' => true]; }
            $payment = DB::table('flight_payments')->where('booking_id', $id)->first();
            if (!$payment || $payment->amount != $booking->total) FlightStore::fail('payment', 'Số tiền thanh toán không khớp đơn đã lưu.');
            $otherEvent = DB::table('flight_payments')->where('event_id', $eventId)->where('booking_id', '!=', $id)->exists();
            if ($otherEvent) abort(409, 'Mã thanh toán đã được dùng cho đơn khác.');
            if ($payment->status === 'succeeded' && $booking->status === 'confirmed') return $this->detail($id, $customerId);
            if ($booking->status !== 'held' || $booking->schedule_affected) FlightStore::fail('booking', 'Đơn đã hết hạn, bị hủy hoặc có lịch thay đổi nên không xác nhận thanh toán được.');
            foreach (DB::table('flight_booking_legs')->where('booking_id', $id)->get() as $leg) {
                $snapshot = FlightStore::decode($leg->snapshot); $current = DB::table('flight_segments')->find($leg->segment_id);
                if ($current->status !== 'scheduled' || Clock::parse($current->departure_at, 'UTC') <= FlightStore::now() || $current->departure_at !== Clock::parse($snapshot['departure_utc'])->utc()->toDateTimeString() || $current->arrival_at !== Clock::parse($snapshot['arrival_utc'])->utc()->toDateTimeString()) FlightStore::fail('booking', 'Lịch bay đã thay đổi hoặc chuyến đã khởi hành nên không xác nhận được. Liên hệ khách để đặt chuyến khác.');
            }
            DB::table('flight_payments')->where('booking_id', $id)->update(['status' => 'succeeded', 'event_id' => $eventId, 'paid_at' => FlightStore::now(), 'updated_at' => FlightStore::now()]);
            DB::table('flight_bookings')->where('id', $id)->update(['status' => 'confirmed', 'payment_status' => 'succeeded', 'updated_at' => FlightStore::now()]);
            return $this->detail($id, $customerId);
        });
        if ($result['expired'] ?? false) FlightStore::fail('booking', 'Đơn đã hết thời gian giữ chỗ, ghế đã được trả lại. Nếu khách đã chuyển tiền, hãy liên hệ khách để hoàn tiền hoặc đặt lại.');
        return $result;
    }

    /** Admin xác nhận đã nhận tiền chuyển khoản. Mọi kiểm tra hạn, số tiền và lịch bay nằm trong pay(). */
    public function confirmByAdmin(int $id): array
    {
        $booking = DB::table('flight_bookings')->find($id) ?? abort(404, 'Không tìm thấy đơn vé.');
        $wasConfirmed = $booking->status === 'confirmed';
        $result = $this->pay($id, (int) $booking->customer_id, (string) Str::uuid());
        if (!$wasConfirmed && Schema::hasTable('customer_notifications')) {
            DB::table('customer_notifications')->insert(['customer_id' => $booking->customer_id, 'type' => 'payment_success',
                'data' => FlightStore::json(['title' => 'Thanh toán vé máy bay thành công', 'message' => 'Angel đã nhận tiền cho đơn vé '.$booking->reference.'.', 'link' => '/flights/bookings/'.$id]),
                'created_at' => FlightStore::now(), 'updated_at' => FlightStore::now()]);
        }
        return $result;
    }

    public function cancel(int $id, int $customerId): array
    {
        return FlightStore::atomic(function () use ($id, $customerId) {
            $booking = DB::table('flight_bookings')->where(['id' => $id, 'customer_id' => $customerId])->first() ?? abort(404);
            if ($booking->status !== 'held') FlightStore::fail('booking', 'Chỉ hủy được đơn đang chờ thanh toán; đơn đã thanh toán không tự hủy.');
            $this->releaseLocked($booking, Clock::parse($booking->expires_at, 'UTC') <= FlightStore::now() ? 'expired' : 'cancelled');
            return $this->detail($id, $customerId);
        });
    }
}
