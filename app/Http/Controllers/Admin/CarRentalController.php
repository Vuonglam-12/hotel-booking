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
    public function pricing() { return response()->json(['data' => $this->cars->adminPricing()]); }
    public function saveExtra(Request $r, ?int $id = null) { return response()->json(['data' => $this->cars->saveExtra($r->all(), $id)], $id ? 200 : 201); }
    public function saveRule(Request $r, ?int $id = null) { return response()->json(['data' => $this->cars->saveRule($r->all(), $id)], $id ? 200 : 201); }
    public function deleteRule(int $id) { $this->cars->deleteRule($id); return response()->json(['ok' => true]); }
    public function documentFile(int $id)
    {
        [$path, $mime, $name] = $this->cars->documentFile($id, null);
        return response()->file($path, ['Content-Type' => $mime, 'Content-Disposition' => 'inline; filename="'.addslashes($name).'"', 'X-Content-Type-Options' => 'nosniff']);
    }
    public function reviewDocument(Request $r, int $id)
    {
        $d = $r->validate(['action' => 'required|in:approve,reject', 'note' => 'nullable|string|max:200']);
        return response()->json(['data' => $this->cars->reviewDocument($id, $d['action'], $d['note'] ?? null)]);
    }
}
