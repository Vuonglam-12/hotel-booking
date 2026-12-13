<?php

namespace App\Http\Controllers;

use App\Services\Payments\PayOSBookingPaymentService;
use App\Services\Payments\PayOSException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class PayOSController extends Controller
{
    /** Customer: QR + checkout link for the current payment attempt. */
    public function create(Request $r, int $id, PayOSBookingPaymentService $payos)
    {
        try {
            return response()->json($payos->linkFor($id, (int) $r->user('sanctum')->id));
        } catch (PayOSException $e) {
            Log::warning('payOS link creation failed.', ['booking_id' => $id, 'error' => $e->getMessage()]);
            $body = ['message' => 'Chưa tạo được mã thanh toán payOS. Vui lòng thử lại sau ít phút.'];
            if (app()->environment(['local', 'testing'])) $body['detail'] = $e->getMessage();
            return response()->json($body, 502);
        }
    }

    /** Customer: latest state, read from payOS on the server side. */
    public function status(Request $r, int $id, PayOSBookingPaymentService $payos)
    {
        return response()->json($payos->statusFor($id, (int) $r->user('sanctum')->id));
    }

    /** Public payOS webhook. Only a payload signed with the checksum key is acted upon. */
    public function webhook(Request $r, PayOSBookingPaymentService $payos)
    {
        if (!$payos->enabled()) return response()->json(['success' => false, 'message' => 'payOS is disabled.'], 503);
        $payload = json_decode($r->getContent(), true, 512, JSON_BIGINT_AS_STRING);
        if (!is_array($payload)) return response()->json(['success' => false], 400);
        try {
            $outcome = $payos->handleWebhook($payload);
        } catch (\Throwable $e) {
            // The scheduler re-checks open links every minute, so the payment is not lost.
            Log::warning('payOS webhook processing deferred.', ['error' => $e->getMessage()]);
            return response()->json(['success' => true, 'deferred' => true]);
        }
        if ($outcome === 'invalid') return response()->json(['success' => false, 'message' => 'Invalid signature.'], 400);
        return response()->json(['success' => true]);
    }
}
