<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CarRentalService;
use Illuminate\Http\Request;

final class CarRentalController extends Controller
{
    public function __construct(private CarRentalService $cars) {}

    public function vehicles() { return response()->json(['data' => $this->cars->adminVehicles(), 'categories' => CarRentalService::CATEGORIES]); }
    public function store(Request $r) { return response()->json(['data' => $this->cars->saveVehicle($r->all())], 201); }
    public function update(Request $r, int $id) { return response()->json(['data' => $this->cars->saveVehicle($r->all(), $id)]); }
    public function destroy(int $id) { return response()->json(['result' => $this->cars->deleteVehicle($id)]); }
    public function orders(Request $r) { return response()->json(['data' => $this->cars->adminOrders($r->query('status'))]); }
    public function status(Request $r, int $id)
    {
        $d = $r->validate(['action' => 'required|in:confirm,cancel,complete']);
        return response()->json(['data' => $this->cars->adminStatus($id, $d['action'])]);
    }
}
