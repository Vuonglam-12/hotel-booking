<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Flights\{FlightStore, FlightCatalog, FlightSearch, FlightBooking};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FlightController extends Controller
{
    private function ready(): void { abort_unless(FlightStore::ready(), 503, 'Chạy migration Chuyến bay trước khi quản lý dữ liệu.'); }
    public function index(Request $r)
    {
        $this->ready();
        $v = $r->validate(['date' => 'nullable|date_format:Y-m-d', 'page' => 'nullable|integer|min:1']);
        $rows = DB::table('flight_segments')->when($v['date'] ?? null, fn($q, $date) => $q->where('departure_date', $date))->orderBy('departure_at')->paginate(30);
        $rows->setCollection($rows->getCollection()->map(fn($leg) => ['record' => $leg, 'detail' => app(FlightSearch::class)->segment($leg)]));
        return response()->json(['meta' => app(FlightCatalog::class)->meta(), 'segments' => $rows, 'stats' => $this->stats(),
            'segment_options' => DB::table('flight_segments')->where('departure_at', '>', FlightStore::now())->where('status', 'scheduled')->orderBy('departure_at')->limit(500)->get()->map(fn($leg) => app(FlightSearch::class)->segment($leg)),
            'checks' => DB::table('flight_schedule_checks')->orderByDesc('checked_at')->get(),
            'itineraries' => DB::table('flight_demo_itineraries')->orderByDesc('id')->get()->map(fn($row) => (array) $row + ['segment_ids' => DB::table('flight_itinerary_legs')->where('itinerary_id', $row->id)->orderBy('position')->pluck('segment_id')])])->header('Cache-Control', 'no-store');
    }
    public function bookings(Request $r)
    {
        $this->ready();
        $v = $r->validate(['status' => 'nullable|in:held,confirmed,closed', 'page' => 'nullable|integer|min:1']);
        app(FlightBooking::class)->expire();
        $status = $v['status'] ?? null;
        $rows = DB::table('flight_bookings')
            ->when($status === 'closed', fn($q) => $q->whereIn('status', ['cancelled', 'expired']))
            ->when(in_array($status, ['held', 'confirmed'], true), fn($q) => $q->where('status', $status))
            ->orderByDesc('id')->paginate(20);
        $names = DB::table('customer')->whereIn('id', $rows->getCollection()->pluck('customer_id'))->pluck('name', 'id');
        $rows->setCollection($rows->getCollection()->map(fn($b) => app(FlightBooking::class)->detail($b->id) + ['customer_name' => $names[$b->customer_id] ?? '—']));
        return response()->json(['bookings' => $rows, 'stats' => $this->stats()])->header('Cache-Control', 'no-store');
    }
    public function confirmPayment(int $id) { $this->ready(); return response()->json(app(FlightBooking::class)->confirmByAdmin($id)); }
    public function cancelBooking(int $id)
    {
        $this->ready();
        $booking = DB::table('flight_bookings')->find($id) ?? abort(404, 'Không tìm thấy đơn vé.');
        return response()->json(app(FlightBooking::class)->cancel($id, (int) $booking->customer_id));
    }
    private function stats(): array
    {
        $groups = DB::table('flight_bookings')->selectRaw('status, COUNT(*) as orders, SUM(total) as amount')->groupBy('status')->get()->keyBy('status');
        return ['held' => (int) ($groups['held']->orders ?? 0), 'confirmed' => (int) ($groups['confirmed']->orders ?? 0),
            'revenue' => (int) ($groups['confirmed']->amount ?? 0),
            'upcoming' => DB::table('flight_segments')->where('status', 'scheduled')->where('departure_at', '>', FlightStore::now())->count()];
    }
    public function catalog(Request $r, string $kind, ?int $id = null) { $this->ready(); return response()->json(app(FlightCatalog::class)->catalog($kind, $r->all(), $id)); }
    public function save(Request $r, ?int $id = null) { $this->ready(); return response()->json(app(FlightCatalog::class)->save($r->all(), $id, $r->user('admin')->id)); }
    public function check(Request $r) { $this->ready(); return response()->json(app(FlightCatalog::class)->check($r->all())); }
    public function import(Request $r)
    {
        $this->ready();
        $v = $r->validate(['rows' => 'required|array|min:1|max:500', 'rows.*' => 'required|array']);
        return response()->json(['imported' => count(app(FlightCatalog::class)->import($v['rows'], $r->user('admin')->id))]);
    }
    public function itinerary(Request $r) { $this->ready(); return response()->json(app(FlightCatalog::class)->itinerary($r->all())); }
    public function deactivate(int $id) { $this->ready(); DB::table('flight_demo_itineraries')->where('id', $id)->update(['active' => false]); return response()->json(['message' => 'Đã ngừng bán hành trình ghép; đơn cũ vẫn giữ nguyên.']); }
    public function affected(int $id)
    {
        $this->ready();
        $ids = DB::table('flight_booking_legs')->where('segment_id', $id)->pluck('booking_id');
        return response()->json(['bookings' => DB::table('flight_bookings')->whereIn('id', $ids)->orderByDesc('id')->get()->map(fn($b) => app(FlightBooking::class)->detail($b->id)),
            'changes' => DB::table('flight_schedule_changes')->where('segment_id', $id)->orderByDesc('id')->get()]);
    }
}
