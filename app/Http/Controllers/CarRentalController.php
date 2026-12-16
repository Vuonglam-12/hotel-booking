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
    public function places(Request $r, \App\Services\CarPlaceSuggest $places)
    {
        $d = $r->validate(['location_id' => ['required', 'integer', 'min:1'], 'q' => ['nullable', 'string', 'max:100']]);
        return response()->json($places->suggest((int) $d['location_id'], (string) ($d['q'] ?? '')));
    }
    public function meta() { return response()->json(['categories' => CarRentalService::CATEGORIES, 'hold_minutes' => CarRentalService::HOLD_MINUTES, 'max_days' => CarRentalService::MAX_DAYS, 'locations' => $this->cars->locations()]); }
    public function store(Request $r) { return response()->json(['data' => $this->cars->create($this->customer($r), $r->all())], 201); }
    public function mine(Request $r) { return response()->json(['data' => $this->cars->mine($this->customer($r))]); }
    public function show(Request $r, int $id) { return response()->json(['data' => $this->cars->order($id, $this->customer($r)->id)]); }
    public function invoice(Request $r, int $id)
    {
        $order = $this->cars->orderRow($id);
        abort_unless($order && (int) $order->customer_id === (int) $this->customer($r)->id, 404);
        abort_unless(in_array($order->status, ['confirmed', 'completed'], true), 409, 'Biên lai chỉ có sau khi đơn đã thanh toán.');
        return response($this->cars->receiptPdf($order), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="ANGEL-bien-lai-thue-xe-'.$id.'.pdf"']);
    }
    public function payCreate(Request $r, int $id, \App\Services\Payments\CarPayOSService $pay)
    {
        try {
            $host = strtolower($r->getHost());
            $origin = in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true) ? $r->getSchemeAndHttpHost() : null;
            return response()->json($pay->linkFor($id, $this->customer($r), $origin));
        } catch (\App\Services\Payments\PayOSException $e) {
            \Illuminate\Support\Facades\Log::warning('payOS car link creation failed.', ['order_id' => $id, 'error' => $e->getMessage()]);
            $body = ['message' => 'Chưa tạo được mã thanh toán payOS. Vui lòng thử lại sau ít phút.'];
            if (app()->environment(['local', 'testing'])) $body['detail'] = $e->getMessage();
            return response()->json($body, 502);
        }
    }
    public function payStatus(Request $r, int $id, \App\Services\Payments\CarPayOSService $pay) { return response()->json($pay->statusFor($id, $this->customer($r), $r->boolean('fresh'))); }
    public function payEnabled(\App\Services\Payments\CarPayOSService $pay) { return response()->json(['enabled' => $pay->enabled()]); }
    public function cancel(Request $r, int $id) { return response()->json(['data' => $this->cars->cancel($this->customer($r), $id)]); }
    public function geocode(Request $r, \App\Services\CarPlaceSuggest $places)
    {
        $d = $r->validate(['location_id' => ['required', 'integer', 'min:1'], 'q' => ['nullable', 'string', 'max:160']]);
        return response()->json(['data' => $places->geocode((int) $d['location_id'], (string) ($d['q'] ?? ''))]);
    }
    public function vehicleReviews(int $id) { return response()->json($this->cars->vehicleReviews($id)); }
    public function review(Request $r, int $id) { return response()->json(['data' => $this->cars->review($this->customer($r), $id, $r->all())], 201); }
    public function uploadDocument(Request $r, int $id)
    {
        $r->validate(['kind' => 'required|string', 'file' => 'required|file']);
        return response()->json($this->cars->addDocument($this->customer($r), $id, (string) $r->input('kind'), $r->file('file')), 201);
    }
    public function deleteDocument(Request $r, int $id) { $this->cars->deleteDocument($this->customer($r), $id); return response()->json(['ok' => true]); }
    public function documentFile(Request $r, int $id)
    {
        [$path, $mime, $name] = $this->cars->documentFile($id, $this->customer($r)->id);
        return response()->file($path, ['Content-Type' => $mime, 'Content-Disposition' => 'inline; filename="'.addslashes($name).'"', 'X-Content-Type-Options' => 'nosniff']);
    }
}
