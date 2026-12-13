<?php

namespace App\Http\Controllers;

use App\Services\CarRentalService;
use App\Support\CustomerSessions;
use Illuminate\Http\Request;

final class CarRentalController extends Controller
{
    public function __construct(private CarRentalService $cars) {}

    private function customer(Request $r)
    {
        $c = $r->user();
        abort_if(CustomerSessions::isAdminToken($c, $c->currentAccessToken()), 403, 'Vui lòng dùng phiên khách hàng.');
        return $c;
    }

    public function search(Request $r) { return response()->json($this->cars->search($r->all())); }
    public function meta() { return response()->json(['categories' => CarRentalService::CATEGORIES, 'hold_minutes' => CarRentalService::HOLD_MINUTES, 'max_days' => CarRentalService::MAX_DAYS, 'locations' => $this->cars->locations()]); }
    public function store(Request $r) { return response()->json(['data' => $this->cars->create($this->customer($r), $r->all())], 201); }
    public function mine(Request $r) { return response()->json(['data' => $this->cars->mine($this->customer($r))]); }
    public function show(Request $r, int $id) { return response()->json(['data' => $this->cars->order($id, $this->customer($r)->id)]); }
    public function cancel(Request $r, int $id) { return response()->json(['data' => $this->cars->cancel($this->customer($r), $id)]); }
}
