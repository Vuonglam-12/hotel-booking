<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\LocalBookingDemoService;
use App\Support\LocalBookingDemo;
use Illuminate\Http\Request;

/** Tab "Thanh toán" của khách: các lượt thanh toán của riêng tài khoản đang đăng nhập. */
final class CustomerPaymentController extends Controller
{
    public function index(Request $request)
    {
        $customerId = (int) $request->user('sanctum')->id;
        // Đơn quá hạn giữ phòng được chuyển sang hủy trước khi liệt kê, để không mời khách trả một đơn đã hết hạn.
        if (LocalBookingDemo::enabled()) app(LocalBookingDemoService::class)->expireDue($customerId);

        $page = Payment::query()->select('payment.*')
            ->selectRaw('(select (b.expires_at is null or b.expires_at > CURRENT_TIMESTAMP) from booking b where b.id = payment.booking_id) as hold_open')
            ->selectRaw('(select UNIX_TIMESTAMP(b.expires_at) from booking b where b.id = payment.booking_id) as hold_epoch')
            ->whereHas('booking', fn ($q) => $q->where('customer_id', $customerId))
            ->with(['booking:id,hotel_id,check_in,check_out,status,total_price', 'booking.hotel:id,name', 'booking.invoice:id,booking_id', 'payosLinks:id,payment_id'])
            ->orderByDesc('payment.id')->paginate(15)->withQueryString();

        return response()->json([
            'data' => $page->getCollection()->map(fn (Payment $p) => $this->present($p))->values(),
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]);
    }

    private function present(Payment $p): array
    {
        $booking = $p->booking;
        $bookingStatus = (string) ($booking?->status ?? '');
        $holdOpen = (bool) $p->hold_open;
        $canPay = $bookingStatus === 'pending' && $p->payment_status === 'pending' && $holdOpen;
        [$statusKey, $statusLabel] = match (true) {
            $p->payment_status === 'success' && in_array($bookingStatus, ['cancelled', 'expired'], true) => ['reconciliation', 'Đã nhận tiền · đơn đã hủy, cần đối soát'],
            $p->payment_status === 'success' => ['success', 'Đã thanh toán'],
            $p->payment_status === 'refunded' => ['refunded', 'Đã hoàn tiền'],
            $canPay => ['pending', 'Chờ thanh toán'],
            $p->payment_status === 'failed' && $bookingStatus === 'pending' && $holdOpen => ['failed', 'Thất bại · có thể thử lại'],
            $p->payment_status === 'pending' || $p->payment_status === 'expired' => ['expired', 'Đã hủy hoặc hết hạn'],
            $p->payment_status === 'failed' => ['failed', 'Thất bại'],
            default => ['other', (string) $p->payment_status],
        };
        return [
            'payment_id' => $p->id, 'booking_id' => $p->booking_id, 'hotel' => $booking?->hotel?->name,
            'check_in' => substr((string) $booking?->getRawOriginal('check_in'), 0, 10), 'check_out' => substr((string) $booking?->getRawOriginal('check_out'), 0, 10),
            'amount' => (string) $p->amount, 'method' => $this->method($p),
            'status_key' => $statusKey, 'status' => $statusLabel,
            'reference' => str_replace(['DEMO_LOCAL_', 'DEMO_'], 'ANGEL-PAY-', (string) $p->transaction_id),
            'paid_at' => $p->paid_at?->toIso8601String(), 'created_at' => $p->created_at?->toIso8601String(),
            'can_pay' => $canPay, 'pay_url' => $canPay ? '/payments/bookings/'.$p->booking_id : null,
            'hold_until_utc' => $canPay && $p->hold_epoch ? gmdate('Y-m-d\TH:i:s\Z', (int) $p->hold_epoch) : null,
            'has_invoice' => $booking?->invoice !== null,
        ];
    }

    private function method(Payment $p): string
    {
        if ($p->payosLinks->isNotEmpty()) return 'payOS · QR ngân hàng';
        return match ((string) $p->payment_method) {
            'demo', 'banking' => 'Chuyển khoản ngân hàng', 'vnpay' => 'VNPay', 'cash' => 'Tiền mặt', '' => '—', default => (string) $p->payment_method,
        };
    }
}
