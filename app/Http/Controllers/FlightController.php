<?php

namespace App\Http\Controllers;

use App\Services\Flights\{AirlineBrand, FlightStore, FlightCatalog, FlightSearch, FlightBooking};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FlightController extends Controller
{
    private function ready(): void { abort_unless(FlightStore::ready(), 503, 'Chức năng Chuyến bay chưa được cài đặt dữ liệu. Vui lòng liên hệ quản trị.'); }
    public function meta()
    {
        $this->ready();
        $meta = app(FlightCatalog::class)->meta();
        return response()->json($meta + [
            'demo_cabins' => FlightSearch::demoCabins(),
            'airline_brands' => AirlineBrand::displayBrands($meta['airlines']),
        ]);
    }
    public function search(Request $r) { $this->ready(); return response()->json(app(FlightSearch::class)->search($r->all()))->header('Cache-Control', 'no-store'); }
    public function quote(Request $r)
    {
        $this->ready();
        $v = $r->validate(['itineraries' => 'required|array|min:1|max:2', 'itineraries.*' => 'required|string|max:30', 'cabin' => 'required|string|max:40', 'journey_type' => 'required|in:one-way,round-trip']);
        if (count($v['itineraries']) !== ($v['journey_type'] === 'round-trip' ? 2 : 1)) FlightStore::fail('itineraries', 'Chọn đủ số chiều tương ứng với một chiều/khứ hồi.');
        app(FlightBooking::class)->expire();
        $search = app(FlightSearch::class);
        return response()->json($search->quote($v['itineraries'], $search->guests($r->all()), $v['cabin']))->header('Cache-Control', 'no-store');
    }
    public function hold(Request $r)
    {
        $this->ready(); $result = app(FlightBooking::class)->hold($r->user()->id, $r->all());
        return response()->json($result, !empty($result['price_changed']) ? 409 : 200)->header('Cache-Control', 'no-store');
    }
    public function mine(Request $r)
    {
        $this->ready(); app(FlightBooking::class)->expire();
        $rows = DB::table('flight_bookings')->where('customer_id', $r->user()->id)->orderByDesc('id')->paginate(10);
        $rows->setCollection($rows->getCollection()->map(fn($b) => app(FlightBooking::class)->detail($b->id, $r->user()->id)));
        return response()->json($rows)->header('Cache-Control', 'no-store');
    }
    public function show(Request $r, int $id) { $this->ready(); app(FlightBooking::class)->expire(); return response()->json(app(FlightBooking::class)->detail($id, $r->user()->id))->header('Cache-Control', 'no-store'); }
    public function cancel(Request $r, int $id) { $this->ready(); return response()->json(app(FlightBooking::class)->cancel($id, $r->user()->id)); }
}
