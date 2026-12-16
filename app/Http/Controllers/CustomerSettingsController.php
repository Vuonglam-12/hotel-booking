<?php

namespace App\Http\Controllers;

use App\Services\CustomerSettingsService;
use App\Support\CustomerSessions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CustomerSettingsController extends Controller
{
    public function __construct(private CustomerSettingsService $settings) {}

    private function customer(Request $r)
    {
        $customer = $r->user();
        abort_if(CustomerSessions::isAdminToken($customer, $customer->currentAccessToken()), 403, 'Vui lòng dùng phiên khách hàng.');
        return $customer;
    }

    public function show(Request $r): JsonResponse
    {
        $c = $this->customer($r);
        return response()->json(['data' => $this->settings->get($c), 'deletion_request' => $this->settings->deletionRequest($c)]);
    }

    public function update(Request $r): JsonResponse
    {
        return response()->json(['data' => $this->settings->save($this->customer($r), $r->all())]);
    }

    public function export(Request $r)
    {
        $c = $this->customer($r);
        return response()->json($this->settings->export($c), 200, ['Content-Disposition' => 'attachment; filename="angel-du-lieu-cua-toi.json"', 'Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public function revokeOthers(Request $r): JsonResponse
    {
        $c = $this->customer($r);
        $this->settings->confirmPassword($c, $r->input('password'));
        $token = $c->currentAccessToken();
        return response()->json(['revoked' => $this->settings->revokeOthers($c, $token instanceof \Laravel\Sanctum\PersonalAccessToken ? $token->id : null)]);
    }

    public function requestDeletion(Request $r): JsonResponse
    {
        $c = $this->customer($r);
        $this->settings->confirmPassword($c, $r->input('password'));
        return response()->json(['deletion_request' => $this->settings->requestDeletion($c)], 201);
    }

    public function cancelDeletion(Request $r): JsonResponse
    {
        $this->settings->cancelDeletion($this->customer($r));
        return response()->json(['deletion_request' => null]);
    }
}
