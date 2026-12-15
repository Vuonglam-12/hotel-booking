<?php

namespace App\Services;

use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Thuê xe: tìm xe trống, báo giá, giữ xe 15 phút, đơn của khách. Giờ theo múi giờ Việt Nam. */
class CarRentalService
{
    public const TZ = 'Asia/Ho_Chi_Minh';
    public const HOLD_MINUTES = 15;
    public const MAX_DAYS = 30;
    public const MAX_PENDING = 3;
    public const REFUND_NOTE = 'Đơn đã thanh toán nhưng bị hủy: cần hoàn tiền thủ công cho khách.';
    public const CATEGORIES = ['economy' => 'Phổ thông', 'sedan' => 'Sedan', 'suv' => 'SUV', 'mpv' => 'MPV (gia đình)', 'van' => 'Xe 16 chỗ'];

    public function ready(): bool { return Schema::hasTable('car_vehicle') && Schema::hasTable('car_order'); }

    private function fail(string $message, int $status = 422, string $field = 'form'): never
    {
        throw new HttpResponseException(response()->json(['message' => $message, 'errors' => [$field => [$message]]], $status));
    }

    /** Thành phố đang có xe cho thuê. */
    public function locations(): array
    {
        if (!$this->ready()) return [];
        return DB::table('car_vehicle as v')->join('location as l', 'l.id', '=', 'v.location_id')->where('v.status', 'active')->groupBy('l.id', 'l.name')->orderBy('l.name')
            ->get(['l.id', 'l.name', DB::raw('COUNT(*) as vehicles')])->map(fn ($r) => ['id' => (int) $r->id, 'name' => $r->name, 'vehicles' => (int) $r->vehicles])->all();
    }

    public static function now(): CarbonImmutable { return CarbonImmutable::now(self::TZ); }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable} */
    public function period(array $input): array
    {
        $v = validator($input, ['pickup_at' => ['required', 'date_format:Y-m-d H:i'], 'dropoff_at' => ['required', 'date_format:Y-m-d H:i']],
            ['pickup_at.required' => 'Chọn thời gian nhận xe.', 'dropoff_at.required' => 'Chọn thời gian trả xe.', 'pickup_at.date_format' => 'Thời gian nhận xe chưa hợp lệ.', 'dropoff_at.date_format' => 'Thời gian trả xe chưa hợp lệ.'])->validate();
        $from = CarbonImmutable::createFromFormat('Y-m-d H:i', $v['pickup_at'], self::TZ);
        $to = CarbonImmutable::createFromFormat('Y-m-d H:i', $v['dropoff_at'], self::TZ);
        if ($from->lt(self::now()->subMinutes(1))) $this->fail('Thời gian nhận xe đã qua. Chọn thời điểm sau hiện tại.', 422, 'pickup_at');
        if ($to->lte($from)) $this->fail('Thời gian trả xe phải sau thời gian nhận xe.', 422, 'dropoff_at');
        if ($from->addDays(self::MAX_DAYS)->lt($to)) $this->fail('Thuê tối đa '.self::MAX_DAYS.' ngày mỗi đơn.', 422, 'dropoff_at');
        return [$from, $to];
    }

    public function days(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return max(1, (int) ceil($from->diffInMinutes($to) / 1440)); // mỗi 24 giờ (làm tròn lên) là một ngày thuê
    }

    /** Số xe còn trống của một mẫu trong khoảng thời gian (đơn đang giữ chưa hết hạn và đơn đã xác nhận đều chiếm xe). */
    public function free(object $vehicle, CarbonImmutable $from, CarbonImmutable $to, ?int $exceptOrder = null): int
    {
        $busy = DB::table('car_order')->where('vehicle_id', $vehicle->id)
            ->where(fn ($q) => $q->where('status', 'confirmed')->orWhere(fn ($q) => $q->where('status', 'pending')->where('expires_at', '>', self::now()->format('Y-m-d H:i:s'))))
            ->where('pickup_at', '<', $to->format('Y-m-d H:i:s'))->where('dropoff_at', '>', $from->format('Y-m-d H:i:s'))
            ->when($exceptOrder, fn ($q) => $q->where('id', '!=', $exceptOrder))->count();
        return max(0, (int) $vehicle->quantity - $busy);
    }

    /** Quy tắc phụ thu đang bật (cuối tuần, cao điểm). */
    private function rules(): array
    {
        return Schema::hasTable('car_price_rule') ? DB::table('car_price_rule')->where('active', 1)->get()->all() : [];
    }

    /** Danh mục tùy chọn thêm đang bật (hoặc tất cả cho Admin). */
    public function extrasCatalog(bool $onlyActive = true): array
    {
        if (!Schema::hasTable('car_extra')) return [];
        return DB::table('car_extra')->when($onlyActive, fn ($q) => $q->where('active', 1))->orderBy('sort')->orderBy('id')->get()
            ->map(fn ($e) => ['id' => (int) $e->id, 'code' => $e->code, 'name' => $e->name, 'description' => $e->description, 'price' => (int) $e->price, 'per' => $e->per, 'max_qty' => (int) $e->max_qty, 'active' => (bool) $e->active, 'sort' => (int) $e->sort])->all();
    }

    /** Phụ thu theo từng ngày thuê: mỗi ngày áp quy tắc có % cao nhất (không cộng dồn). @return array{0:int,1:list<array>} */
    private function surcharge(int $unit, CarbonImmutable $from, int $days): array
    {
        $rules = $this->rules();
        if (!$rules) return [0, []];
        $lines = []; $total = 0;
        for ($i = 0; $i < $days; $i++) {
            $day = $from->startOfDay()->addDays($i);
            $best = null;
            foreach ($rules as $r) {
                $hit = $r->kind === 'weekend' ? $day->dayOfWeekIso >= 6 : ($r->starts_on && $r->ends_on && $day->toDateString() >= $r->starts_on && $day->toDateString() <= $r->ends_on);
                if ($hit && (!$best || $r->percent > $best->percent)) $best = $r;
            }
            if (!$best) continue;
            $amount = (int) round($unit * $best->percent / 100);
            $key = $best->id;
            $lines[$key] ??= ['label' => $best->name, 'percent' => (int) $best->percent, 'days' => 0, 'amount' => 0];
            $lines[$key]['days']++; $lines[$key]['amount'] += $amount; $total += $amount;
        }
        return [$total, array_values($lines)];
    }

    /** Chuẩn hóa/kiểm tra tùy chọn thêm: nhận [code => số lượng] hoặc [['code'=>..,'quantity'=>..]]. */
    private function normalizeExtras(array $extras, int $days): array
    {
        $want = [];
        foreach ($extras as $k => $v) {
            [$code, $qty] = is_array($v) ? [(string) ($v['code'] ?? ''), (int) ($v['quantity'] ?? 1)] : [(string) $k, (int) $v];
            if ($code !== '' && $qty > 0) $want[$code] = ($want[$code] ?? 0) + $qty;
        }
        if (!$want) return [];
        $catalog = collect($this->extrasCatalog())->keyBy('code');
        $out = [];
        foreach ($want as $code => $qty) {
            $e = $catalog->get($code);
            if (!$e) $this->fail('Tùy chọn thêm "'.$code.'" không còn được cung cấp.', 422, 'extras');
            if ($qty > $e['max_qty']) $this->fail($e['name'].': tối đa '.$e['max_qty'].'.', 422, 'extras');
            $out[] = ['code' => $code, 'name' => $e['name'], 'quantity' => $qty, 'unit_price' => $e['price'], 'per' => $e['per'], 'amount' => $e['price'] * $qty * ($e['per'] === 'day' ? $days : 1)];
        }
        return $out;
    }

    public function quote(object $vehicle, CarbonImmutable $from, CarbonImmutable $to, string $journey, array $extras = []): array
    {
        if (!in_array($journey, ['self-drive', 'with-driver'], true)) $this->fail('Chọn hình thức thuê xe.', 422, 'journey_type');
        if ($journey === 'with-driver' && $vehicle->driver_price_per_day === null) $this->fail('Mẫu xe này chưa có dịch vụ tài xế.', 422, 'journey_type');
        $days = $this->days($from, $to);
        $unit = (int) $vehicle->price_per_day;
        $driver = $journey === 'with-driver' ? (int) $vehicle->driver_price_per_day * $days : 0;
        [$surcharge, $surchargeLines] = $this->surcharge($unit, $from, $days);
        $extraRows = $this->normalizeExtras($extras, $days);
        $extrasTotal = array_sum(array_column($extraRows, 'amount'));
        return ['days' => $days, 'unit_price' => $unit, 'driver_fee' => $driver, 'surcharge' => $surcharge, 'surcharge_lines' => $surchargeLines,
            'extras' => $extraRows, 'extras_total' => $extrasTotal, 'total_price' => $unit * $days + $surcharge + $driver + $extrasTotal,
            'deposit' => $journey === 'self-drive' ? (int) $vehicle->deposit : 0];
    }

    public function present(object $v): array
    {
        return ['id' => (int) $v->id, 'location_id' => (int) $v->location_id, 'name' => $v->name, 'brand' => $v->brand, 'category' => $v->category,
            'category_label' => self::CATEGORIES[$v->category] ?? $v->category, 'seats' => (int) $v->seats, 'luggage' => (int) $v->luggage,
            'transmission' => $v->transmission, 'fuel' => $v->fuel, 'features' => json_decode((string) $v->features, true) ?: [], 'image_url' => $v->image_url,
            'price_per_day' => (int) $v->price_per_day, 'driver_price_per_day' => $v->driver_price_per_day === null ? null : (int) $v->driver_price_per_day,
            'deposit' => (int) $v->deposit];
    }

    public function search(array $input): array
    {
        abort_unless($this->ready(), 503, 'Dịch vụ thuê xe chưa được cập nhật cơ sở dữ liệu (php artisan migrate).');
        $f = validator($input, ['location_id' => ['required', 'integer', 'min:1'], 'seats' => ['nullable', 'integer', 'min:2', 'max:60'],
            'category' => ['nullable', 'in:'.implode(',', array_keys(self::CATEGORIES))], 'journey_type' => ['nullable', 'in:self-drive,with-driver'],
            'transmission' => ['nullable', 'in:manual,automatic'], 'fuel' => ['nullable', 'in:petrol,diesel,hybrid,electric'], 'max_price' => ['nullable', 'integer', 'min:1']],
            ['location_id.required' => 'Chọn thành phố nhận xe.'])->validate();
        [$from, $to] = $this->period($input);
        $journey = $f['journey_type'] ?? 'self-drive';
        $rows = DB::table('car_vehicle')->where('status', 'active')->where('location_id', $f['location_id'])
            ->when($f['seats'] ?? null, fn ($q, $s) => $q->where('seats', '>=', $s))->when($f['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->when($f['transmission'] ?? null, fn ($q, $t) => $q->where('transmission', $t))->when($f['fuel'] ?? null, fn ($q, $x) => $q->where('fuel', $x))
            ->when($f['max_price'] ?? null, fn ($q, $m) => $q->where('price_per_day', '<=', $m))->orderBy('price_per_day')->get();
        $ratings = Schema::hasTable('car_review') && $rows->isNotEmpty()
            ? DB::table('car_review')->whereIn('vehicle_id', $rows->pluck('id'))->groupBy('vehicle_id')->get(['vehicle_id', DB::raw('AVG(rating) as avg'), DB::raw('COUNT(*) as n')])->keyBy('vehicle_id') : collect();
        $out = [];
        foreach ($rows as $v) {
            if ($journey === 'with-driver' && $v->driver_price_per_day === null) continue;
            $free = $this->free($v, $from, $to);
            $r = $ratings->get($v->id);
            $out[] = [...$this->present($v), 'available' => $free, 'quote' => $this->quote($v, $from, $to, $journey),
                'rating_avg' => $r ? round((float) $r->avg, 1) : null, 'rating_count' => $r ? (int) $r->n : 0,
                // Hết xe: gợi ý ngày nhận gần nhất (trong 14 ngày tới) còn xe cho cùng độ dài thuê.
                'next_free_pickup' => $free < 1 ? $this->nextFree($v, $from, $to) : null];
        }
        return ['data' => $out, 'extras' => $this->extrasCatalog(), 'period' => ['pickup_at' => $from->format('Y-m-d H:i'), 'dropoff_at' => $to->format('Y-m-d H:i'), 'days' => $this->days($from, $to)], 'journey_type' => $journey];
    }

    private function nextFree(object $v, CarbonImmutable $from, CarbonImmutable $to): ?string
    {
        for ($i = 1; $i <= 14; $i++) {
            if ($this->free($v, $from->addDays($i), $to->addDays($i)) >= 1) return $from->addDays($i)->format('Y-m-d H:i');
        }
        return null;
    }

    public function create(Customer $customer, array $input): array
    {
        abort_unless($this->ready(), 503, 'Dịch vụ thuê xe chưa được cập nhật cơ sở dữ liệu (php artisan migrate).');
        $d = validator($input, [
            'vehicle_id' => ['required', 'integer', 'min:1'], 'journey_type' => ['required', 'in:self-drive,with-driver'],
            'pickup_location' => ['required', 'string', 'min:2', 'max:160'], 'dropoff_location' => ['nullable', 'string', 'max:160'],
            'contact_name' => ['required', 'string', 'min:2', 'max:120'], 'contact_phone' => ['required', 'regex:/^\+?[0-9][0-9 .\-]{6,20}$/'],
            'contact_email' => ['nullable', 'email:rfc', 'max:100'], 'note' => ['nullable', 'string', 'max:300'], 'extras' => ['nullable', 'array', 'max:10'],
        ], ['pickup_location.required' => 'Nhập địa điểm nhận xe.', 'contact_name.required' => 'Nhập họ tên người thuê.', 'contact_phone.required' => 'Nhập số điện thoại.', 'contact_phone.regex' => 'Số điện thoại chưa hợp lệ.'])->validate();
        [$from, $to] = $this->period($input);
        return DB::transaction(function () use ($customer, $d, $from, $to) {
            Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $vehicle = DB::table('car_vehicle')->where('id', $d['vehicle_id'])->where('status', 'active')->lockForUpdate()->first();
            if (!$vehicle) $this->fail('Mẫu xe này không còn cho thuê.', 404, 'vehicle_id');
            $pending = DB::table('car_order')->where('customer_id', $customer->id)->where('status', 'pending')->where('expires_at', '>', self::now()->format('Y-m-d H:i:s'))->count();
            if ($pending >= self::MAX_PENDING) $this->fail('Bạn đang giữ '.self::MAX_PENDING.' đơn thuê xe chờ thanh toán. Hãy hoàn tất hoặc hủy bớt rồi đặt tiếp.', 409);
            $q = $this->quote($vehicle, $from, $to, $d['journey_type'], (array) ($d['extras'] ?? []));
            // Bấm đúp / quay lại rồi gửi lại: dùng lại đơn đang giữ y hệt thay vì giữ thêm một xe nữa.
            $same = DB::table('car_order')->where('customer_id', $customer->id)->where('vehicle_id', $vehicle->id)->where('status', 'pending')
                ->where('expires_at', '>', self::now()->format('Y-m-d H:i:s'))->where('journey_type', $d['journey_type'])
                ->where('pickup_at', $from->format('Y-m-d H:i:s'))->where('dropoff_at', $to->format('Y-m-d H:i:s'))->orderByDesc('id')->first();
            if ($same && (int) $same->total_price === $q['total_price']) {
                DB::table('car_order')->where('id', $same->id)->update(['pickup_location' => trim($d['pickup_location']), 'dropoff_location' => trim($d['dropoff_location'] ?? '') ?: trim($d['pickup_location']),
                    'contact_name' => trim($d['contact_name']), 'contact_phone' => trim($d['contact_phone']), 'contact_email' => $d['contact_email'] ?? null, 'note' => $d['note'] ?? null]);
                return $this->order((int) $same->id, $customer->id);
            }
            if ($same) DB::table('car_order')->where('id', $same->id)->update(['status' => 'cancelled']);   // đổi tùy chọn thêm: thay đơn giữ cũ bằng đơn mới
            if ($this->free($vehicle, $from, $to) < 1) $this->fail('Rất tiếc, xe này đã được đặt hết trong thời gian bạn chọn. Hãy đổi giờ hoặc chọn xe khác.', 409, 'vehicle_id');
            $id = DB::table('car_order')->insertGetId([
                'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id, 'journey_type' => $d['journey_type'],
                'pickup_location' => trim($d['pickup_location']), 'dropoff_location' => trim($d['dropoff_location'] ?? '') ?: trim($d['pickup_location']),
                'pickup_at' => $from->format('Y-m-d H:i:s'), 'dropoff_at' => $to->format('Y-m-d H:i:s'), 'days' => $q['days'], 'unit_price' => $q['unit_price'],
                'driver_fee' => $q['driver_fee'], 'total_price' => $q['total_price'], 'deposit' => $q['deposit'], 'status' => 'pending',
                'expires_at' => self::now()->addMinutes(self::HOLD_MINUTES)->format('Y-m-d H:i:s'), 'contact_name' => trim($d['contact_name']),
                'contact_phone' => trim($d['contact_phone']), 'contact_email' => $d['contact_email'] ?? null, 'note' => $d['note'] ?? null,
            ]);
            if (Schema::hasColumn('car_order', 'surcharge_total')) DB::table('car_order')->where('id', $id)->update(['surcharge_total' => $q['surcharge'], 'extras_total' => $q['extras_total']]);
            if (Schema::hasTable('car_order_extra')) foreach ($q['extras'] as $e) DB::table('car_order_extra')->insert(['car_order_id' => $id] + $e);
            return $this->order($id, $customer->id);
        });
    }

    /** Đơn (của khách, hoặc bất kỳ khi $customerId=null cho Admin); tự chuyển "hết hạn" nếu quá hạn giữ xe. */
    public function order(int $id, ?int $customerId): array
    {
        $o = DB::table('car_order as o')->join('car_vehicle as v', 'v.id', '=', 'o.vehicle_id')->join('location as l', 'l.id', '=', 'v.location_id')
            ->where('o.id', $id)->when($customerId !== null, fn ($q) => $q->where('o.customer_id', $customerId))
            ->first(['o.*', 'v.name as vehicle_name', 'v.category', 'v.seats', 'v.transmission', 'v.fuel', 'v.image_url', 'l.name as location_name']);
        abort_unless($o, 404);
        if ($o->status === 'pending' && $o->expires_at <= self::now()->format('Y-m-d H:i:s')) {
            DB::table('car_order')->where('id', $id)->where('status', 'pending')->update(['status' => 'expired']);
            $o->status = 'expired';
        }
        $row = (array) $o;
        $row['extras'] = Schema::hasTable('car_order_extra') ? DB::table('car_order_extra')->where('car_order_id', $id)->orderBy('id')->get(['code', 'name', 'quantity', 'unit_price', 'per', 'amount'])->map(fn ($e) => (array) $e)->all() : [];
        $row['documents'] = $this->documents($id);
        $row['review'] = Schema::hasTable('car_review') ? (($rv = DB::table('car_review')->where('car_order_id', $id)->first(['rating', 'comment'])) ? (array) $rv : null) : null;
        return $row;
    }

    public function mine(Customer $customer): array
    {
        abort_unless($this->ready(), 503, 'Dịch vụ thuê xe chưa được cập nhật cơ sở dữ liệu (php artisan migrate).');
        $this->expireDue();
        return DB::table('car_order as o')->join('car_vehicle as v', 'v.id', '=', 'o.vehicle_id')->join('location as l', 'l.id', '=', 'v.location_id')
            ->where('o.customer_id', $customer->id)->orderByDesc('o.id')->limit(100)
            ->get(['o.*', 'v.name as vehicle_name', 'v.category', 'v.seats', 'v.transmission', 'v.fuel', 'v.image_url', 'l.name as location_name'])->map(fn ($r) => (array) $r)->all();
    }

    public function expireDue(): int
    {
        return $this->ready() ? DB::table('car_order')->where('status', 'pending')->where('expires_at', '<=', self::now()->format('Y-m-d H:i:s'))->update(['status' => 'expired']) : 0;
    }

    /**
     * Tiền đã về qua payOS (idempotent). Đủ tiền và đơn còn giữ xe (hoặc hết hạn nhưng xe vẫn trống) → xác nhận.
     * Thiếu tiền, hoặc đơn đã hủy/hết hạn mà xe đã có người khác → giữ nguyên và ghi `payment_issue` cho Admin đối soát.
     */
    public function confirmPaid(int $orderId, int $paid): void
    {
        $becameConfirmed = false;
        DB::transaction(function () use ($orderId, $paid, &$becameConfirmed) {
            $o = DB::table('car_order')->where('id', $orderId)->lockForUpdate()->first();
            if (!$o || in_array($o->status, ['confirmed', 'completed'], true)) return;
            $now = self::now()->format('Y-m-d H:i:s');
            if ($paid < (int) $o->total_price) { DB::table('car_order')->where('id', $orderId)->update(['payment_issue' => 'Đã nhận '.number_format($paid, 0, ',', '.').' ₫, thiếu so với '.number_format((int) $o->total_price, 0, ',', '.').' ₫; cần đối soát.']); return; }
            $ok = $o->status === 'pending';
            if ($o->status === 'expired' || ($o->status === 'pending' && $o->expires_at <= $now)) {
                $vehicle = DB::table('car_vehicle')->where('id', $o->vehicle_id)->lockForUpdate()->first();
                $ok = $this->free($vehicle, CarbonImmutable::parse($o->pickup_at, self::TZ), CarbonImmutable::parse($o->dropoff_at, self::TZ), $orderId) >= 1;
            }
            if ($ok) { DB::table('car_order')->where('id', $orderId)->update(['status' => 'confirmed', 'paid_at' => $now, 'expires_at' => null, 'payment_issue' => null]); $becameConfirmed = true; return; }
            DB::table('car_order')->where('id', $orderId)->update(['payment_issue' => 'Khách đã chuyển '.number_format($paid, 0, ',', '.').' ₫ nhưng đơn đã '.($o->status === 'cancelled' ? 'hủy' : 'hết hạn giữ xe').' và xe không còn trống; cần hoàn tiền/đối soát.']);
        });
        if ($becameConfirmed) $this->sendConfirmation($orderId);
    }

    /** Gửi thư xác nhận + biên lai; lỗi gửi thư không làm hỏng việc xác nhận thanh toán. */
    public function sendConfirmation(int $orderId): void
    {
        try {
            $order = $this->orderRow($orderId);
            $to = $order?->contact_email ?: DB::table('customer')->where('id', $order?->customer_id)->value('email');
            if ($order && filter_var($to, FILTER_VALIDATE_EMAIL)) \Illuminate\Support\Facades\Mail::to($to)->send(new \App\Mail\CarOrderConfirmed($order));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Car order confirmation mail not sent.', ['order_id' => $orderId, 'error' => $e->getMessage()]);
        }
    }

    public function orderRow(int $orderId): ?object
    {
        return DB::table('car_order as o')->join('car_vehicle as v', 'v.id', '=', 'o.vehicle_id')->where('o.id', $orderId)->first(['o.*', 'v.name as vehicle_name']);
    }

    /** PDF biên lai (chỉ gọi cho đơn đã thanh toán). */
    public function receiptPdf(object $order): string
    {
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.car-receipt', ['order' => $order])->output();
    }

    public function cancel(Customer $customer, int $id): array
    {
        return DB::transaction(function () use ($customer, $id) {
            $o = DB::table('car_order')->where('id', $id)->where('customer_id', $customer->id)->lockForUpdate()->first();
            abort_unless($o, 404);
            if (!in_array($o->status, ['pending', 'confirmed'], true)) $this->fail('Đơn này không thể hủy ở trạng thái hiện tại.', 409);
            if ($o->status === 'confirmed' && CarbonImmutable::parse($o->pickup_at, self::TZ)->lte(self::now())) $this->fail('Xe đã đến giờ nhận, không thể hủy trên website. Vui lòng liên hệ Angel.', 409);
            DB::table('car_order')->where('id', $id)->update(['status' => 'cancelled'] + ($o->status === 'confirmed' ? ['payment_issue' => self::REFUND_NOTE] : []));
            return $this->order($id, $customer->id);
        });
    }

    // ---------------------------------------------------------------- Admin
    private function vehicleRules(bool $create): array
    {
        $req = $create ? 'required' : 'sometimes';
        return ['location_id' => [$req, 'integer', 'exists:location,id'], 'name' => [$req, 'string', 'min:2', 'max:120'], 'brand' => ['nullable', 'string', 'max:60'],
            'category' => [$req, 'in:'.implode(',', array_keys(self::CATEGORIES))], 'seats' => [$req, 'integer', 'between:2,60'], 'luggage' => ['sometimes', 'integer', 'between:0,30'],
            'transmission' => ['sometimes', 'in:manual,automatic'], 'fuel' => ['sometimes', 'in:petrol,diesel,hybrid,electric'],
            'features' => ['nullable', 'array', 'max:12'], 'features.*' => ['string', 'max:40'], 'image_url' => ['nullable', 'string', 'max:500', 'regex:#^(https://|/)#'],
            'price_per_day' => [$req, 'integer', 'between:1,100000000'], 'driver_price_per_day' => ['nullable', 'integer', 'between:0,100000000'],
            'deposit' => ['sometimes', 'integer', 'between:0,1000000000'], 'quantity' => ['sometimes', 'integer', 'between:1,500'], 'status' => ['sometimes', 'in:active,inactive']];
    }

    public function adminVehicles(): array
    {
        abort_unless($this->ready(), 503, 'Chưa có bảng thuê xe (php artisan migrate).');
        return DB::table('car_vehicle as v')->join('location as l', 'l.id', '=', 'v.location_id')->orderBy('l.name')->orderBy('v.price_per_day')
            ->get(['v.*', 'l.name as location_name'])->map(fn ($v) => [...$this->present($v), 'status' => $v->status, 'quantity' => (int) $v->quantity, 'location_name' => $v->location_name])->all();
    }

    public function saveVehicle(array $input, ?int $id = null): array
    {
        abort_unless($this->ready(), 503, 'Chưa có bảng thuê xe (php artisan migrate).');
        $d = validator($input, $this->vehicleRules($id === null))->validate();
        if (array_key_exists('features', $d)) $d['features'] = json_encode(array_values(array_unique($d['features'] ?? [])), JSON_UNESCAPED_UNICODE);
        if ($id === null) { $id = DB::table('car_vehicle')->insertGetId($d); }
        else { abort_unless(DB::table('car_vehicle')->where('id', $id)->exists(), 404); if ($d) DB::table('car_vehicle')->where('id', $id)->update($d); }
        return $this->present(DB::table('car_vehicle')->find($id));
    }

    /** Xe đã có đơn thì chuyển "ngừng cho thuê" thay vì xóa, để giữ lịch sử đơn. */
    public function deleteVehicle(int $id): string
    {
        abort_unless(DB::table('car_vehicle')->where('id', $id)->exists(), 404);
        if (DB::table('car_order')->where('vehicle_id', $id)->exists()) { DB::table('car_vehicle')->where('id', $id)->update(['status' => 'inactive']); return 'inactive'; }
        DB::table('car_vehicle')->where('id', $id)->delete();
        return 'deleted';
    }

    public function adminOrders(?string $status): array
    {
        abort_unless($this->ready(), 503, 'Chưa có bảng thuê xe (php artisan migrate).');
        $this->expireDue();
        return DB::table('car_order as o')->join('car_vehicle as v', 'v.id', '=', 'o.vehicle_id')->join('customer as c', 'c.id', '=', 'o.customer_id')
            ->when($status, fn ($q) => $q->where('o.status', $status))->orderByDesc('o.id')->limit(200)
            ->get(['o.*', 'v.name as vehicle_name', 'c.name as customer_name', 'c.email as customer_email'])->map(fn ($r) => (array) $r + ['documents' => $this->documents((int) $r->id)])->all();
    }

    /** confirm: ghi nhận đã nhận tiền (khi thanh toán chưa tự động); cancel; complete: sau khi khách trả xe. */
    public function adminStatus(int $id, string $action): array
    {
        $row = DB::transaction(function () use ($id, $action) {
            $o = DB::table('car_order')->where('id', $id)->lockForUpdate()->first();
            abort_unless($o, 404);
            $now = self::now()->format('Y-m-d H:i:s');
            $rule = ['confirm' => [['pending'], 'confirmed', ['paid_at' => $now, 'expires_at' => null]], 'cancel' => [['pending', 'confirmed'], 'cancelled', []], 'complete' => [['confirmed'], 'completed', []]][$action] ?? null;
            if (!$rule) $this->fail('Thao tác không hợp lệ.', 422);
            if (!in_array($o->status, $rule[0], true)) $this->fail('Đơn đang ở trạng thái "'.$o->status.'" nên không thực hiện được thao tác này.', 409);
            if ($action === 'confirm' && $o->expires_at !== null && $o->expires_at <= $now) {
                $vehicle = DB::table('car_vehicle')->where('id', $o->vehicle_id)->lockForUpdate()->first();
                if ($this->free($vehicle, CarbonImmutable::parse($o->pickup_at, self::TZ), CarbonImmutable::parse($o->dropoff_at, self::TZ), $id) < 1) $this->fail('Đơn đã hết hạn giữ xe và xe đã được đặt hết, không xác nhận được.', 409);
            }
            DB::table('car_order')->where('id', $id)->update(['status' => $rule[1], ...$rule[2]] + ($action === 'cancel' && $o->status === 'confirmed' ? ['payment_issue' => self::REFUND_NOTE] : []));
            return $this->order($id, null);
        });
        if ($action === 'confirm') $this->sendConfirmation($id);   // xác nhận tay cũng gửi thư + biên lai như khi thanh toán tự động
        return $row;
    }

    // ---------------------------------------------------------------- Giấy tờ người thuê (tự lái)
    public const DOC_KINDS = ['license' => 'Giấy phép lái xe', 'id' => 'CCCD/Hộ chiếu'];

    public function documents(int $orderId): array
    {
        if (!Schema::hasTable('car_order_document')) return [];
        return DB::table('car_order_document')->where('car_order_id', $orderId)->orderBy('id')->get(['id', 'kind', 'original_name', 'status', 'note', 'created_at'])
            ->map(fn ($d) => (array) $d + ['kind_label' => self::DOC_KINDS[$d->kind] ?? $d->kind])->all();
    }

    public function addDocument(Customer $customer, int $orderId, string $kind, \Illuminate\Http\UploadedFile $file): array
    {
        abort_unless(Schema::hasTable('car_order_document'), 503, 'Chưa cập nhật cơ sở dữ liệu (php artisan migrate).');
        if (!isset(self::DOC_KINDS[$kind])) $this->fail('Chọn loại giấy tờ.', 422, 'kind');
        $o = DB::table('car_order')->where('id', $orderId)->where('customer_id', $customer->id)->first();
        abort_unless($o, 404);
        if (!in_array($o->status, ['pending', 'confirmed'], true)) $this->fail('Đơn này không còn nhận giấy tờ.', 409);
        if ($o->journey_type !== 'self-drive') $this->fail('Đơn có tài xế không cần nộp giấy phép lái xe.', 409);
        if (!$file->isValid() || !in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true) || $file->getSize() > 5 * 1024 * 1024) {
            $this->fail('Chỉ nhận ảnh JPG/PNG/WebP hoặc PDF, tối đa 5 MB.', 422, 'file');
        }
        if (DB::table('car_order_document')->where('car_order_id', $orderId)->count() >= 6) $this->fail('Mỗi đơn tối đa 6 tệp giấy tờ.', 409);
        $path = $file->store('car-docs/'.$orderId);
        $id = DB::table('car_order_document')->insertGetId(['car_order_id' => $orderId, 'kind' => $kind, 'path' => $path, 'original_name' => mb_substr($file->getClientOriginalName(), 0, 150), 'mime' => (string) $file->getMimeType()]);
        return ['data' => $this->documents($orderId), 'id' => $id];
    }

    /** Tệp giấy tờ: chủ đơn hoặc Admin ($customerId = null). */
    public function documentFile(int $docId, ?int $customerId): array
    {
        $d = DB::table('car_order_document as d')->join('car_order as o', 'o.id', '=', 'd.car_order_id')->where('d.id', $docId)
            ->when($customerId !== null, fn ($q) => $q->where('o.customer_id', $customerId))->first(['d.path', 'd.mime', 'd.original_name']);
        abort_unless($d && \Illuminate\Support\Facades\Storage::exists($d->path), 404);
        return [\Illuminate\Support\Facades\Storage::path($d->path), $d->mime, $d->original_name];
    }

    public function deleteDocument(Customer $customer, int $docId): void
    {
        $d = DB::table('car_order_document as d')->join('car_order as o', 'o.id', '=', 'd.car_order_id')->where('d.id', $docId)->where('o.customer_id', $customer->id)->first(['d.id', 'd.path', 'd.status']);
        abort_unless($d, 404);
        if ($d->status === 'approved') $this->fail('Giấy tờ đã được duyệt, không thể xóa.', 409);
        \Illuminate\Support\Facades\Storage::delete($d->path);
        DB::table('car_order_document')->where('id', $docId)->delete();
    }

    public function reviewDocument(int $docId, string $action, ?string $note): array
    {
        $d = DB::table('car_order_document')->where('id', $docId)->first();
        abort_unless($d, 404);
        DB::table('car_order_document')->where('id', $docId)->update(['status' => $action === 'approve' ? 'approved' : 'rejected', 'note' => $action === 'approve' ? null : mb_substr((string) $note, 0, 200)]);
        return $this->documents((int) $d->car_order_id);
    }

    // ---------------------------------------------------------------- Đánh giá xe
    public function review(Customer $customer, int $orderId, array $input): array
    {
        abort_unless(Schema::hasTable('car_review'), 503, 'Chưa cập nhật cơ sở dữ liệu (php artisan migrate).');
        $d = validator($input, ['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:500']], ['rating.required' => 'Chọn số sao.', 'rating.between' => 'Chọn từ 1 đến 5 sao.'])->validate();
        $o = DB::table('car_order')->where('id', $orderId)->where('customer_id', $customer->id)->first();
        abort_unless($o, 404);
        if ($o->status !== 'completed') $this->fail('Chỉ đánh giá được sau khi đơn thuê xe hoàn tất.', 409);
        if (DB::table('car_review')->where('car_order_id', $orderId)->exists()) $this->fail('Bạn đã đánh giá đơn này.', 409);
        DB::table('car_review')->insert(['car_order_id' => $orderId, 'customer_id' => $customer->id, 'vehicle_id' => $o->vehicle_id, 'rating' => $d['rating'], 'comment' => isset($d['comment']) ? trim($d['comment']) ?: null : null]);
        return $this->order($orderId, $customer->id);
    }

    public function vehicleReviews(int $vehicleId): array
    {
        if (!Schema::hasTable('car_review')) return ['avg' => null, 'count' => 0, 'reviews' => []];
        $agg = DB::table('car_review')->where('vehicle_id', $vehicleId)->first([DB::raw('AVG(rating) as avg'), DB::raw('COUNT(*) as n')]);
        $rows = DB::table('car_review as r')->join('customer as c', 'c.id', '=', 'r.customer_id')->where('r.vehicle_id', $vehicleId)->orderByDesc('r.id')->limit(10)->get(['r.rating', 'r.comment', 'r.created_at', 'c.name']);
        return ['avg' => $agg && $agg->n ? round((float) $agg->avg, 1) : null, 'count' => (int) ($agg->n ?? 0),
            'reviews' => $rows->map(fn ($r) => ['rating' => (int) $r->rating, 'comment' => $r->comment, 'created_at' => $r->created_at, 'name' => mb_substr((string) $r->name, 0, 1).'***'])->all()];
    }

    // ---------------------------------------------------------------- Admin: tùy chọn thêm, phụ thu
    public function adminPricing(): array
    {
        return ['extras' => $this->extrasCatalog(false), 'rules' => Schema::hasTable('car_price_rule') ? DB::table('car_price_rule')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all() : []];
    }

    public function saveExtra(array $input, ?int $id = null): array
    {
        abort_unless(Schema::hasTable('car_extra'), 503, 'Chưa cập nhật cơ sở dữ liệu (php artisan migrate).');
        $req = $id === null ? 'required' : 'sometimes';
        $d = validator($input, ['code' => [$req, 'regex:/^[a-z0-9_]{2,30}$/'], 'name' => [$req, 'string', 'min:2', 'max:80'], 'description' => ['nullable', 'string', 'max:200'], 'price' => [$req, 'integer', 'between:0,10000000'],
            'per' => ['sometimes', 'in:day,order'], 'max_qty' => ['sometimes', 'integer', 'between:1,10'], 'active' => ['sometimes', 'boolean'], 'sort' => ['sometimes', 'integer', 'between:0,1000']])->validate();
        if ($id === null) { if (DB::table('car_extra')->where('code', $d['code'])->exists()) $this->fail('Mã tùy chọn đã tồn tại.', 422, 'code'); $id = DB::table('car_extra')->insertGetId($d); }
        else { abort_unless(DB::table('car_extra')->where('id', $id)->exists(), 404); unset($d['code']); if ($d) DB::table('car_extra')->where('id', $id)->update($d); }
        return (array) DB::table('car_extra')->find($id);
    }

    public function saveRule(array $input, ?int $id = null): array
    {
        abort_unless(Schema::hasTable('car_price_rule'), 503, 'Chưa cập nhật cơ sở dữ liệu (php artisan migrate).');
        $req = $id === null ? 'required' : 'sometimes';
        $d = validator($input, ['name' => [$req, 'string', 'min:2', 'max:80'], 'kind' => [$req, 'in:weekend,range'], 'percent' => [$req, 'integer', 'between:1,200'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'], 'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'], 'active' => ['sometimes', 'boolean']])->validate();
        if (($d['kind'] ?? null) === 'range' && (empty($d['starts_on']) || empty($d['ends_on']))) $this->fail('Quy tắc theo khoảng ngày cần ngày bắt đầu và kết thúc.', 422, 'starts_on');
        if ($id === null) $id = DB::table('car_price_rule')->insertGetId($d);
        else { abort_unless(DB::table('car_price_rule')->where('id', $id)->exists(), 404); if ($d) DB::table('car_price_rule')->where('id', $id)->update($d); }
        return (array) DB::table('car_price_rule')->find($id);
    }

    public function deleteRule(int $id): void { DB::table('car_price_rule')->where('id', $id)->delete(); }
}
