<?php

namespace App\Http\Controllers;

use App\Services\HotelSaleService;
use App\Services\PromotionService;
use App\Services\RoomPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PromotionController extends Controller
{
    /** GET /offers — có khách sạn giảm giá hoặc mã thì liệt kê, chưa có thì giữ trang "Sắp có". */
    public function offers(PromotionService $promotions, HotelSaleService $sales)
    {
        $list = $promotions->available();
        $hotels = $sales->featured();

        return $list->isEmpty() && $hotels->isEmpty()
            ? view('offers.coming-soon')
            : view('offers.index', ['promotions' => $list, 'sales' => $hotels]);
    }

    /** POST /api/promotions/preview — xem trước mức giảm; không ghi dữ liệu. Giá lấy từ máy chủ. */
    public function preview(Request $request, RoomPricingService $pricing, PromotionService $promotions)
    {
        $data = $request->validate([
            'code' => 'required|string|max:30',
            'hotel_id' => 'required|integer|min:1',
            'room_type_id' => 'required|integer|min:1',
            'check_in' => 'required|date_format:Y-m-d',
            'check_out' => 'required|date_format:Y-m-d|after:check_in',
            'quantity' => 'required|integer|between:1,10',
        ]);
        $quote = $pricing->quote((int) $data['hotel_id'], (int) $data['room_type_id'], $data['check_in'], $data['check_out'], (int) $data['quantity']);
        $customer = auth('sanctum')->id();
        $applied = $promotions->apply(DB::connection(), $data['code'], $quote['total_price'], $customer ? (int) $customer : null, false, (int) $data['hotel_id']);

        return response()->json(\Illuminate\Support\Arr::except($applied, 'promotion_id'))->header('Cache-Control', 'no-store');
    }
}
