<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\HotelSaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HotelSaleController extends Controller
{
    public function index(HotelSaleService $sales)
    {
        $this->ready();
        $rows = DB::table('hotel_sale as s')->join('hotel as h', 'h.id', '=', 's.hotel_id')
            ->orderByDesc('s.ends_on')->orderBy('h.name')
            ->get(['s.id', 's.hotel_id', 'h.name as hotel_name', 's.percent', 's.starts_on', 's.ends_on'])
            ->map(function (object $row) use ($sales) {
                $row->price = $sales->fromPrice((int) $row->hotel_id);

                return $row;
            });

        return response()->json([
            'sales' => $rows,
            'hotels' => DB::table('hotel')->where('status', 'active')->orderBy('name')->get(['id', 'name']),
        ])->header('Cache-Control', 'no-store');
    }

    /** Tạo mới hoặc sửa đợt giảm giá của một khách sạn. */
    public function store(Request $request, HotelSaleService $sales)
    {
        $this->ready();
        $data = $request->validate([
            'hotel_id' => 'required|integer|exists:hotel,id',
            'percent' => 'required|integer|between:1,90',
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on|after_or_equal:' . $sales->today(),
        ], [
            'hotel_id.*' => 'Chọn một khách sạn.',
            'percent.*' => 'Phần trăm giảm là số nguyên từ 1 đến 90.',
            'starts_on.*' => 'Chọn ngày bắt đầu.',
            'ends_on.required' => 'Chọn ngày kết thúc.',
            'ends_on.after_or_equal' => 'Ngày kết thúc phải từ ngày bắt đầu và chưa qua hôm nay.',
        ]);
        DB::transaction(function () use ($data) {
            // Khóa khách sạn để không đổi giá giữa lúc khách đang tạo đơn.
            DB::table('hotel')->where('id', $data['hotel_id'])->lockForUpdate()->first();
            $exists = DB::table('hotel_sale')->where('hotel_id', $data['hotel_id'])->exists();
            DB::table('hotel_sale')->updateOrInsert(
                ['hotel_id' => $data['hotel_id']],
                $data + ['updated_at' => now()] + ($exists ? [] : ['created_at' => now()])
            );
        });

        return response()->json(['message' => 'Đã lưu giá ưu đãi. Các đơn đã đặt giữ nguyên giá.']);
    }

    public function destroy(int $id)
    {
        $this->ready();
        abort_unless(DB::table('hotel_sale')->where('id', $id)->delete(), 404);

        return response()->json(['message' => 'Đã bỏ giảm giá. Khách sạn trở về giá thường.']);
    }

    private function ready(): void
    {
        abort_unless(HotelSaleService::ready(), 503, 'Chưa tạo bảng giá ưu đãi. Chạy migration hotel_sale.');
    }
}
