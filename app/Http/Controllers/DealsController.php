<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Location;
use Illuminate\Support\Facades\DB;

class DealsController extends Controller
{
    public function index()
    {
        // Flash sale — KS giá rẻ nhất, sắp xếp theo giá tăng dần
        $flashSale = Hotel::with(['location'])
            ->where('status', 'active')
            ->withMin(['rooms' => fn($q) => $q->where('status', 'available')->offered()], 'price')
            ->having('rooms_min_price', '>', 0)
            ->orderBy('rooms_min_price', 'asc')
            ->limit(8)
            ->get();

        // Nổi bật — KS rating cao + giá tốt
        $featured = Hotel::with(['location'])
            ->where('status', 'active')
            ->where('avg_rating', '>=', 4.0)
            ->withMin(['rooms' => fn($q) => $q->where('status', 'available')->offered()], 'price')
            ->having('rooms_min_price', '>', 0)
            ->orderBy('avg_rating', 'desc')
            ->limit(4)
            ->get();

        // Theo điểm đến — lấy các location có KS
        $destinations = Location::withCount(['hotels' => fn($q) => $q->where('hotel.status', 'active')])
            ->having('hotels_count', '>', 0)
            ->withMin(['rooms' => fn($q) => $q->where('room.status', 'available')->offered()], 'price')
            ->orderBy('hotels_count', 'desc')
            ->limit(6)
            ->get();

        // Combo tiết kiệm — KS 5 sao giá tốt
        $combos = Hotel::with(['location'])
            ->where('status', 'active')
            ->where('star_rating', '>=', 4)
            ->withMin(['rooms' => fn($q) => $q->where('status', 'available')->offered()], 'price')
            ->having('rooms_min_price', '>', 0)
            ->orderBy('star_rating', 'desc')
            ->limit(3)
            ->get();

        // Locations cho filter
        $locations = Location::withCount(['hotels' => fn($q) => $q->where('hotel.status', 'active')])
            ->having('hotels_count', '>', 0)
            ->orderBy('name')
            ->get();

        // Mã giảm giá thật do Admin tạo; trang không tự bịa phần trăm giảm hay giá gốc.
        $promotions = app(\App\Services\PromotionService::class)->available();

        return view('deals', compact(
            'flashSale', 'featured', 'destinations', 'combos', 'locations', 'promotions'
        ));
    }
}
