<?php

namespace App\Services;

use App\Mail\CustomerNotice;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/** Gửi thư nhắc lịch / ưu đãi / tin mới đúng theo Cài đặt của từng khách; mỗi thư chỉ gửi một lần (notification_log). */
class CustomerNotifier
{
    private const TZ = 'Asia/Ho_Chi_Minh';

    public function enabled(): bool
    {
        return (bool) config('customer-notifications.mail_enabled') && Schema::hasTable('notification_log') && Schema::hasTable('customer_setting');
    }

    /** Khách (đang hoạt động) đã bật tùy chọn $key. Mặc định của từng tùy chọn lấy từ CustomerSettingsService::DEFAULTS. */
    private function optedIn(string $key, array $onlyIds = []): array
    {
        $default = (bool) CustomerSettingsService::DEFAULTS['notifications'][$key];
        $rows = DB::table('customer as c')->leftJoin('customer_setting as s', 's.customer_id', '=', 'c.id')->where('c.role', 'user')
            ->when($onlyIds, fn ($q) => $q->whereIn('c.id', $onlyIds))->get(['c.id', 'c.name', 'c.email', 's.preferences']);
        $out = [];
        foreach ($rows as $r) {
            $prefs = $r->preferences ? json_decode($r->preferences, true) : [];
            $on = array_key_exists($key, $prefs['notifications'] ?? []) ? (bool) $prefs['notifications'][$key] : $default;
            if ($on && filter_var($r->email, FILTER_VALIDATE_EMAIL)) $out[(int) $r->id] = $r;
        }
        return $out;
    }

    private function once(int $customerId, string $kind, string $ref, callable $send): bool
    {
        if (DB::table('notification_log')->where(['customer_id' => $customerId, 'kind' => $kind, 'ref' => $ref])->exists()) return false;
        try { $send(); }
        catch (\Throwable $e) { Log::warning('Customer notification not sent.', ['kind' => $kind, 'customer' => $customerId, 'error' => $e->getMessage()]); return false; }
        DB::table('notification_log')->insertOrIgnore(['customer_id' => $customerId, 'kind' => $kind, 'ref' => $ref]);
        return true;
    }

    private function dmy(string $date): string { return CarbonImmutable::parse($date, self::TZ)->format('d/m/Y'); }

    /** Nhắc trước ngày nhận phòng / nhận xe của đơn đã xác nhận. */
    public function sendReminders(?CarbonImmutable $today = null): int
    {
        if (!$this->enabled()) return 0;
        $day = ($today ?? CarbonImmutable::now(self::TZ))->addDays((int) config('customer-notifications.remind_days_before', 1))->toDateString();
        $sent = 0;
        $users = $this->optedIn('trip_reminders');
        if (!$users) return 0;
        foreach (DB::table('booking as b')->join('hotel as h', 'h.id', '=', 'b.hotel_id')->whereIn('b.customer_id', array_keys($users))->where('b.status', 'confirmed')
            ->whereDate('b.check_in', $day)->get(['b.id', 'b.customer_id', 'b.check_in', 'b.check_out', 'b.num_guests', 'h.name as hotel', 'h.address', 'h.check_in_time']) as $b) {
            $to = app(BookingGuestService::class)->recipient(DB::connection(), (int) $b->id, $users[$b->customer_id]->email) ?? $users[$b->customer_id]->email;
            $sent += (int) $this->once((int) $b->customer_id, 'trip_reminders', 'booking:'.$b->id, fn () => Mail::to($to)->send(new CustomerNotice(
                'Nhắc: ngày mai bạn nhận phòng tại '.$b->hotel.' — Angel', 'Ngày mai bạn nhận phòng', ['Xin chào '.$users[$b->customer_id]->name.', đây là thông tin chuyến đi của bạn:'],
                [['title' => $b->hotel, 'detail' => 'Nhận phòng '.$this->dmy($b->check_in).' từ '.substr((string) $b->check_in_time, 0, 5).' · Trả phòng '.$this->dmy($b->check_out).' · '.$b->num_guests.' khách'.($b->address ? ' · '.$b->address : '')]],
                'Xem đơn đặt phòng', url('/bookings'), 'trip_reminders')));
        }
        if (Schema::hasTable('car_order')) {
            foreach (DB::table('car_order as o')->join('car_vehicle as v', 'v.id', '=', 'o.vehicle_id')->whereIn('o.customer_id', array_keys($users))->where('o.status', 'confirmed')
                ->whereDate('o.pickup_at', $day)->get(['o.id', 'o.customer_id', 'o.pickup_at', 'o.dropoff_at', 'o.pickup_location', 'v.name']) as $o) {
                $sent += (int) $this->once((int) $o->customer_id, 'trip_reminders', 'car:'.$o->id, fn () => Mail::to($users[$o->customer_id]->email)->send(new CustomerNotice(
                    'Nhắc: ngày mai bạn nhận xe thuê — Angel', 'Ngày mai bạn nhận xe', ['Xin chào '.$users[$o->customer_id]->name.', hãy mang theo giấy phép lái xe và CCCD/hộ chiếu khi nhận xe.'],
                    [['title' => $o->name, 'detail' => 'Nhận xe '.substr($o->pickup_at, 11, 5).' ngày '.$this->dmy($o->pickup_at).' tại '.$o->pickup_location.' · Trả xe '.substr($o->dropoff_at, 11, 5).' ngày '.$this->dmy($o->dropoff_at)]],
                    'Xem đơn thuê xe', url('/car-rentals/orders/'.$o->id), 'trip_reminders')));
            }
        }
        // Nhắc trả xe: đơn thuê xe đã xác nhận có ngày trả là hôm nay.
        if (Schema::hasTable('car_order')) {
            $todayDate = ($today ?? CarbonImmutable::now(self::TZ))->toDateString();
            foreach (DB::table('car_order as o')->join('car_vehicle as v', 'v.id', '=', 'o.vehicle_id')->whereIn('o.customer_id', array_keys($users))->where('o.status', 'confirmed')
                ->whereDate('o.dropoff_at', $todayDate)->get(['o.id', 'o.customer_id', 'o.dropoff_at', 'o.dropoff_location', 'v.name']) as $o) {
                $sent += (int) $this->once((int) $o->customer_id, 'trip_reminders', 'car-return:'.$o->id, fn () => Mail::to($users[$o->customer_id]->email)->send(new CustomerNotice(
                    'Nhắc: hôm nay bạn trả xe thuê — Angel', 'Hôm nay bạn trả xe', ['Xin chào '.$users[$o->customer_id]->name.', hãy trả xe đúng giờ, đủ nhiên liệu/pin như lúc nhận để được hoàn cọc nhanh.'],
                    [['title' => $o->name, 'detail' => 'Trả xe lúc '.substr($o->dropoff_at, 11, 5).' tại '.$o->dropoff_location]],
                    'Xem đơn thuê xe', url('/car-rentals/orders/'.$o->id), 'trip_reminders')));
            }
        }
        return $sent;
    }

    /** Gửi mã giảm giá đang chạy cho khách đã bật "ưu đãi", mỗi mã một lần cho mỗi khách. */
    public function sendOffers(?CarbonImmutable $today = null): int
    {
        if (!$this->enabled() || !Schema::hasTable('promotion')) return 0;
        $d = ($today ?? CarbonImmutable::now(self::TZ))->toDateString();
        $promos = DB::table('promotion')->where('active', true)->where(fn ($q) => $q->whereNull('starts_on')->orWhere('starts_on', '<=', $d))
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $d))->orderByDesc('id')->limit(30)->get();
        if ($promos->isEmpty()) return 0;
        $sent = 0;
        foreach ($this->optedIn('offers') as $id => $c) {
            $fresh = $promos->filter(fn ($p) => !DB::table('notification_log')->where(['customer_id' => $id, 'kind' => 'offers', 'ref' => 'promo:'.$p->id])->exists())->take((int) config('customer-notifications.offers_per_mail', 5))->values();
            if ($fresh->isEmpty()) continue;
            $ok = true;
            try {
                Mail::to($c->email)->send(new CustomerNotice('Ưu đãi mới từ Angel', 'Ưu đãi dành cho bạn', ['Xin chào '.$c->name.', đây là các mã giảm giá đang áp dụng:'],
                    $fresh->map(fn ($p) => ['title' => $p->code.' — '.$p->name, 'detail' => ($p->discount_type === 'percent' ? 'Giảm '.rtrim(rtrim($p->discount_value, '0'), '.').'%' : 'Giảm '.number_format((float) $p->discount_value, 0, ',', '.').' ₫')
                        .($p->ends_on ? ' · đến '.$this->dmy($p->ends_on) : '')])->all(), 'Xem ưu đãi', url('/offers'), 'offers'));
            } catch (\Throwable $e) { Log::warning('Offers mail not sent.', ['customer' => $id, 'error' => $e->getMessage()]); $ok = false; }
            if ($ok) { foreach ($fresh as $p) DB::table('notification_log')->insertOrIgnore(['customer_id' => $id, 'kind' => 'offers', 'ref' => 'promo:'.$p->id]); $sent++; }
        }
        return $sent;
    }

    /** Tin tính năng mới (soạn tay) cho khách đã bật "tin tính năng mới". $key chống gửi lặp cùng một bản tin. */
    public function sendNews(string $key, string $title, string $body, bool $dryRun = false): int
    {
        if (!$this->enabled()) return 0;
        $sent = 0;
        foreach ($this->optedIn('product_news') as $id => $c) {
            if ($dryRun) { $sent++; continue; }
            $sent += (int) $this->once($id, 'product_news', 'news:'.$key, fn () => Mail::to($c->email)->send(new CustomerNotice($title.' — Angel', $title, ['Xin chào '.$c->name.',', $body], [], 'Khám phá Angel', url('/'), 'product_news')));
        }
        return $sent;
    }
}
