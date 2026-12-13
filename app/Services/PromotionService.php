<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mã giảm giá cho đơn đặt phòng.
 * Số tiền được tính bằng xu (1/100 đồng) để tổng đơn, thanh toán và hóa đơn khớp tuyệt đối.
 */
final class PromotionService
{
    /** Khách luôn phải trả ít nhất 1.000đ, kể cả khi mức giảm lớn hơn đơn. */
    private const MIN_PAYABLE_CENTS = 100000;

    public static function ready(?Connection $db = null): bool
    {
        $schema = ($db ?? DB::connection())->getSchemaBuilder();
        return $schema->hasTable('promotion') && $schema->hasTable('booking_promotion');
    }

    public static function normalize(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    /**
     * Kiểm tra mã và tính tiền. Khi tạo đơn phải gọi trong transaction với $lock = true
     * để hai khách không cùng lấy lượt cuối.
     */
    public function apply(Connection $db, string $code, string $subtotal, ?int $customer, bool $lock = false, ?int $hotel = null): array
    {
        if (!self::ready($db)) $this->fail('Chức năng mã giảm giá chưa sẵn sàng.');
        $query = $db->table('promotion')->where('code', self::normalize($code));
        if ($lock) $query->lockForUpdate();
        $promotion = $query->first();
        if (!$promotion || !$promotion->active) $this->fail('Mã giảm giá không tồn tại hoặc đã tạm dừng.');

        $today = $this->today();
        if ($promotion->starts_on && $today < $promotion->starts_on) {
            $this->fail('Mã giảm giá áp dụng từ ngày ' . CarbonImmutable::parse($promotion->starts_on)->format('d/m/Y') . '.');
        }
        if ($promotion->ends_on && $today > $promotion->ends_on) $this->fail('Mã giảm giá đã hết hạn.');
        // Voucher riêng chỉ dùng được ở đúng khách sạn của nó.
        if (($promotion->hotel_id ?? null) !== null && (int) $promotion->hotel_id !== $hotel) {
            $this->fail('Mã này chỉ dùng tại ' . $db->table('hotel')->where('id', $promotion->hotel_id)->value('name') . '.');
        }

        $subtotalCents = $this->cents($subtotal);
        $minimum = $this->cents($promotion->min_order);
        if ($subtotalCents < $minimum) $this->fail('Đơn cần từ ' . $this->vnd($minimum) . ' để dùng mã này.');
        if ($promotion->usage_limit !== null && $this->uses($db, (int) $promotion->id, null, $lock) >= $promotion->usage_limit) {
            $this->fail('Mã giảm giá đã hết lượt sử dụng.');
        }
        // Khách chưa đăng nhập chỉ được xem trước; các điều kiện theo tài khoản được kiểm tra lại khi đặt.
        if ($customer !== null) {
            if ($this->uses($db, (int) $promotion->id, $customer, $lock) > 0) $this->fail('Bạn đã dùng mã này. Mỗi tài khoản dùng một lần.');
            if ($promotion->first_booking_only && $this->hasBooking($db, $customer, $lock)) $this->fail('Mã này chỉ dành cho lần đặt phòng đầu tiên.');
        }

        $discount = $this->discountCents($promotion, $subtotalCents);
        if ($discount <= 0) $this->fail('Mã này không áp dụng được cho giá trị đơn hiện tại.');

        return [
            'promotion_id' => (int) $promotion->id,
            'code' => $promotion->code,
            'subtotal' => $this->decimal($subtotalCents),
            'discount_amount' => $this->decimal($discount),
            'total_price' => $this->decimal($subtotalCents - $discount),
        ];
    }

    /** Lưu mức giảm đã chốt cùng đơn; sửa mã sau này không làm đổi đơn cũ. */
    public function attach(Connection $db, int $bookingId, array $applied): void
    {
        $db->table('booking_promotion')->insert([
            'booking_id' => $bookingId,
            'promotion_id' => $applied['promotion_id'],
            'code' => $applied['code'],
            'subtotal' => $applied['subtotal'],
            'discount_amount' => $applied['discount_amount'],
        ]);
    }

    public function forBooking(int $bookingId, ?Connection $db = null): ?array
    {
        $db ??= DB::connection();
        if (!self::ready($db)) return null;
        $row = $db->table('booking_promotion')->where('booking_id', $bookingId)->first(['code', 'subtotal', 'discount_amount']);
        return $row ? (array) $row : null;
    }

    public static function hasHotelColumn(): bool
    {
        return DB::connection()->getSchemaBuilder()->hasColumn('promotion', 'hotel_id');
    }

    /**
     * Các mã khách có thể dùng hôm nay, cho trang Ưu đãi.
     * Truyền $hotel để chỉ lấy mã dùng được ở khách sạn đó, voucher riêng xếp trước.
     */
    public function available(?int $hotel = null): Collection
    {
        if (!self::ready()) return collect();
        $db = DB::connection();
        $today = $this->today();
        $query = $db->table('promotion as p')->where('p.active', true)
            ->where(fn ($q) => $q->whereNull('p.starts_on')->orWhere('p.starts_on', '<=', $today))
            ->where(fn ($q) => $q->whereNull('p.ends_on')->orWhere('p.ends_on', '>=', $today));
        if (self::hasHotelColumn()) {
            $query->leftJoin('hotel as h', 'h.id', '=', 'p.hotel_id')->select('p.*', 'h.name as hotel_name');
            if ($hotel !== null) {
                $query->where(fn ($q) => $q->whereNull('p.hotel_id')->orWhere('p.hotel_id', $hotel))->orderByRaw('p.hotel_id IS NULL');
            }
        }

        return $query->orderByRaw('p.ends_on IS NULL')->orderBy('p.ends_on')->orderBy('p.id')->get()
            ->filter(fn ($p) => $p->usage_limit === null || $this->uses($db, (int) $p->id) < $p->usage_limit)
            ->map(fn ($p) => $this->present($p))->values();
    }

    /** Số lượt đang giữ hoặc đã dùng của mỗi mã. */
    public function uses(Connection $db, int $promotionId, ?int $customer = null, bool $lock = false): int
    {
        $query = $this->holding($db)->where('bp.promotion_id', $promotionId)
            ->when($customer !== null, fn ($q) => $q->where('b.customer_id', $customer));
        // Đọc có khóa để thấy lượt vừa được transaction khác ghi (InnoDB REPEATABLE READ).
        return $lock ? $query->lockForUpdate()->get(['bp.id'])->count() : $query->count();
    }

    public function present(object $p): array
    {
        $headline = $p->discount_type === 'percent'
            ? 'Giảm ' . rtrim(rtrim(number_format((float) $p->discount_value, 2, ',', '.'), '0'), ',') . '%'
            : 'Giảm ' . $this->vnd($this->cents($p->discount_value));
        if ($p->discount_type === 'percent' && $p->max_discount !== null) $headline .= ', tối đa ' . $this->vnd($this->cents($p->max_discount));

        $conditions = [];
        $minimum = $this->cents($p->min_order);
        if (!empty($p->hotel_name)) $conditions[] = 'Chỉ dùng tại ' . $p->hotel_name;
        $conditions[] = $minimum > 0 ? 'Đơn từ ' . $this->vnd($minimum) : 'Không yêu cầu đơn tối thiểu';
        if ($p->first_booking_only) $conditions[] = 'Chỉ lần đặt phòng đầu tiên';
        $conditions[] = 'Mỗi tài khoản dùng một lần';

        // Con số lớn in bên trái voucher: "15%" hoặc "150K".
        $value = $p->discount_type === 'percent'
            ? rtrim(rtrim(number_format((float) $p->discount_value, 2, ',', '.'), '0'), ',') . '%'
            : rtrim(rtrim(number_format((float) $p->discount_value / 1000, 1, ',', '.'), '0'), ',') . 'K';

        return [
            'code' => $p->code,
            'name' => $p->name,
            'value' => $value,
            'headline' => $headline,
            'conditions' => $conditions,
            'min_order' => intdiv($minimum, 100),
            'own_hotel' => ($p->hotel_id ?? null) !== null,
            'first_booking_only' => (bool) $p->first_booking_only,
            'expires' => $p->ends_on ? 'Hạn dùng: ' . CarbonImmutable::parse($p->ends_on)->format('d/m/Y') : 'Chưa giới hạn thời gian',
        ];
    }

    /** Đơn đã hủy, hết hạn hoặc quá hạn giữ phòng trả lại lượt dùng. */
    private function holding(Connection $db): Builder
    {
        return $this->active($db, $db->table('booking_promotion as bp')->join('booking as b', 'b.id', '=', 'bp.booking_id'));
    }

    private function hasBooking(Connection $db, int $customer, bool $lock): bool
    {
        $query = $this->active($db, $db->table('booking as b'))->where('b.customer_id', $customer);
        if ($lock) $query->lockForUpdate();
        return $query->first(['b.id']) !== null;
    }

    private function active(Connection $db, Builder $query): Builder
    {
        $query->whereIn('b.status', ['pending', 'confirmed', 'completed']);
        if ($db->getSchemaBuilder()->hasTable('booking_demo')) {
            $query->leftJoin('booking_demo as d', 'd.booking_id', '=', 'b.id')
                ->where(fn ($q) => $q->where('b.status', '!=', 'pending')->orWhereNull('d.booking_id')
                    ->orWhereRaw('d.expires_at_epoch > UNIX_TIMESTAMP()'));
        }
        return $query;
    }

    private function discountCents(object $promotion, int $subtotal): int
    {
        if ($promotion->discount_type === 'percent') {
            // discount_value "10.00" -> 1000 phần vạn.
            $discount = intdiv($subtotal * $this->cents($promotion->discount_value), 10000);
            if ($promotion->max_discount !== null) $discount = min($discount, $this->cents($promotion->max_discount));
        } else {
            $discount = $this->cents($promotion->discount_value);
        }
        $discount = min($discount, $subtotal - self::MIN_PAYABLE_CENTS);

        return max(0, intdiv($discount, 100) * 100); // Làm tròn xuống đến đồng.
    }

    private function today(): string
    {
        return CarbonImmutable::today('Asia/Ho_Chi_Minh')->toDateString();
    }

    private function cents(mixed $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '');
        return (int) $whole * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function decimal(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function vnd(int $cents): string
    {
        return number_format(intdiv($cents, 100), 0, ',', '.') . 'đ';
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['promo_code' => $message]);
    }
}
