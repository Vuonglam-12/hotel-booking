<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Giá ưu đãi theo khách sạn do Admin đặt: giảm theo % cho các đêm ở trong khoảng ngày đã chọn. */
final class HotelSaleService
{
    public static function ready(): bool
    {
        return \App\Support\SchemaMemo::hasTable('hotel_sale');
    }

    public function today(): string
    {
        return CarbonImmutable::today('Asia/Ho_Chi_Minh')->toDateString();
    }

    /** Đợt giảm giá chưa kết thúc của một khách sạn, hoặc null. */
    public function forHotel(int $hotelId): ?object
    {
        if (!self::ready()) return null;

        return DB::table('hotel_sale')->where('hotel_id', $hotelId)->where('ends_on', '>=', $this->today())->first();
    }

    /** Giá sau giảm (đơn vị: xu), làm tròn đến đồng. */
    public static function discounted(int $cents, int $percent): int
    {
        return max(100, (int) round($cents * (100 - $percent) / 10000) * 100);
    }

    /** Thẻ khách sạn đang giảm giá cho trang Ưu đãi. */
    public function featured(): Collection
    {
        if (!self::ready()) return collect();
        $sales = DB::table('hotel_sale')->where('ends_on', '>=', $this->today())->orderByDesc('percent')->orderBy('id')->get();
        $hotels = Hotel::with(['location', 'images'])->where('status', 'active')
            ->whereIn('id', $sales->pluck('hotel_id'))->get()->keyBy('id');

        return $sales->map(function (object $sale) use ($hotels) {
            $hotel = $hotels->get($sale->hotel_id);
            $price = $hotel ? $this->fromPrice((int) $hotel->id) : null;
            if ($price === null) return null;

            $today = CarbonImmutable::today('Asia/Ho_Chi_Minh');
            // Mở trang khách sạn với sẵn một đêm trong đợt giảm, để thấy ngay giá đã giảm.
            $checkIn = min(max($today->addDay()->toDateString(), $sale->starts_on), $sale->ends_on);

            return [
                'id' => (int) $hotel->id,
                'name' => $hotel->name,
                'city' => $hotel->location?->name,
                'stars' => (int) $hotel->star_rating,
                'image' => $hotel->cover_image_url,
                'percent' => (int) $sale->percent,
                'price' => $price,
                'sale_price' => intdiv(self::discounted($price * 100, (int) $sale->percent), 100),
                'starts_on' => $sale->starts_on,
                'ends_on' => $sale->ends_on,
                'url' => route('hotel.detail', ['id' => $hotel->id, 'check_in' => $checkIn,
                    'check_out' => CarbonImmutable::parse($checkIn)->addDay()->toDateString()]),
            ];
        })->filter()->values();
    }

    /** Giá cơ bản rẻ nhất đang bán — cùng nguồn giá dùng để tính tiền đặt phòng. */
    public function fromPrice(int $hotelId): ?int
    {
        $types = Room::where('hotel_id', $hotelId)->where('status', 'available')->offered()->distinct()->pluck('room_type_id');
        $catalog = app(HotelRoomTypeService::class);
        $price = $types->map(fn ($type) => $catalog->effective($hotelId, (int) $type))
            ->filter(fn ($type) => (float) $type->base_price > 0 && !in_array($type->status, ['inactive', 'archived'], true))
            ->min(fn ($type) => (float) $type->base_price);

        return $price === null ? null : (int) round($price);
    }
}
