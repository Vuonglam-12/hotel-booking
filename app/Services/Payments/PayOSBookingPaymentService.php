<?php

namespace App\Services\Payments;

use App\Services\LocalBookingDemoService;
use App\Support\LocalBookingDemo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * payOS for the current booking flow: one payment link per payment attempt; the booking is confirmed only after
 * payOS itself reports the money (verified webhook or a server-side status query), never from the browser.
 */
final class PayOSBookingPaymentService
{
    private const ACTIVE = ['PENDING', 'PROCESSING', 'UNDERPAID'];

    public function __construct(private PayOSClient $client, private LocalBookingDemoService $bookings) {}

    public function enabled(): bool
    {
        return $this->client->enabled();
    }

    /** Customer: reuse the open payOS link of the current attempt, or create one that expires with the room hold. */
    public function linkFor(int $bookingId, int $customerId, ?string $origin = null): array
    {
        abort_unless($this->enabled(), 503, 'Thanh toán payOS chưa được bật.');
        $state = $this->bookings->detail($bookingId, $customerId); // ownership + lazy hold expiry
        $booking = $state['booking']; $payment = $state['payment'];
        abort_unless($booking['status'] === 'pending' && $payment['payment_status'] === 'pending', 409, 'Đơn không còn chờ thanh toán.');
        $db = LocalBookingDemo::connection(); $now = $this->epoch();
        $active = $db->table('payos_payment_link')->where('payment_id', $payment['id'])->whereIn('status', self::ACTIVE)->orderByDesc('id')->first();
        if ($active && (int) $active->expires_at_epoch > $now + 30) return $this->present($active);

        $amount = $this->wholeVnd((string) $booking['total_price']);
        $expires = (int) strtotime($state['expires_at_utc']);
        abort_unless($expires > $now + 60, 409, 'Thời gian giữ phòng sắp hết. Vui lòng đặt lại để thanh toán.');
        $orderCode = $this->newOrderCode();
        // payOS sends the customer back here after paying: the address the customer is actually using beats APP_URL.
        $base = rtrim((string) (config('services.payos.return_base_url') ?: $origin ?: config('app.url')), '/');
        $page = $base.'/payments/bookings/'.$bookingId;
        $description = 'Thanh toan tien phong'; // 21 ký tự, không dấu (nội dung chuyển khoản); đơn được nhận diện bằng orderCode/tài khoản ảo, không bằng nội dung // payOS: tối đa 9 ký tự với tài khoản không liên kết, 25 ký tự nói chung.
        abort_if(strlen($description) > 25, 422, 'Mã đơn quá dài cho nội dung chuyển khoản payOS.');

        $data = $this->client->createPaymentLink([
            'orderCode' => $orderCode, 'amount' => $amount, 'description' => $description,
            'returnUrl' => $page.'?payos=return', 'cancelUrl' => $page.'?payos=cancel', 'expiredAt' => $expires,
            'items' => [['name' => mb_substr('Đặt phòng #'.$bookingId.' - '.($booking['summary']['hotel'] ?? 'Angel'), 0, 100), 'quantity' => 1, 'price' => $amount]],
        ]);
        if ((string) ($data['orderCode'] ?? '') !== (string) $orderCode || (int) ($data['amount'] ?? -1) !== $amount
            || !filled($data['checkoutUrl'] ?? null) || !filled($data['qrCode'] ?? null)) {
            throw new PayOSException('payOS trả về liên kết không khớp đơn hàng.');
        }

        $row = $db->transaction(function () use ($db, $bookingId, $payment, $orderCode, $amount, $description, $data, $expires) {
            $current = $db->table('payment')->where('id', $payment['id'])->lockForUpdate()->first();
            $other = $db->table('payos_payment_link')->where('payment_id', $payment['id'])->whereIn('status', self::ACTIVE)
                ->where('expires_at_epoch', '>', $this->epoch() + 30)->lockForUpdate()->first();
            if (!$current || $current->payment_status !== 'pending' || $other) return $other ?: null;
            $values = [
                'booking_id' => $bookingId, 'payment_id' => $payment['id'], 'order_code' => $orderCode,
                'payment_link_id' => $data['paymentLinkId'] ?? null, 'amount' => $amount, 'description' => $description,
                'checkout_url' => $data['checkoutUrl'], 'qr_code' => $data['qrCode'], 'status' => strtoupper((string) ($data['status'] ?? 'PENDING')),
                'expires_at_epoch' => $expires, 'created_at' => DB::raw('CURRENT_TIMESTAMP'), 'updated_at' => DB::raw('CURRENT_TIMESTAMP'),
            ];
            if ($this->hasReceiverColumns()) {
                $values += ['bank_bin' => isset($data['bin']) ? substr((string) $data['bin'], 0, 10) : null,
                    'account_number' => isset($data['accountNumber']) ? substr((string) $data['accountNumber'], 0, 30) : null,
                    'account_name' => isset($data['accountName']) ? mb_substr((string) $data['accountName'], 0, 100) : null];
            }
            $id = $db->table('payos_payment_link')->insertGetId($values);
            return $db->table('payos_payment_link')->find($id);
        }, 3);
        if (!$row || (int) $row->order_code !== $orderCode) {
            $this->cancelQuietly($orderCode, 'Trùng lượt thanh toán');
            abort_unless($row, 409, 'Đơn không còn chờ thanh toán.');
        }
        if ($active) $this->cancelQuietly((int) $active->order_code, 'Thay bằng mã mới');
        return $this->present($row);
    }

    /**
     * Customer page polling. One cheap read of our own tables; payOS is asked only when the last answer is old enough
     * (shorter when the customer has just come back from payOS), and never to send mail: the page does that afterwards.
     */
    public function statusFor(int $bookingId, int $customerId, bool $fresh = false): array
    {
        abort_unless($this->enabled(), 503, 'Thanh toán payOS chưa được bật.');
        $db = LocalBookingDemo::connection();
        $booking = $db->table('booking as b')->join('customer as c', 'c.id', '=', 'b.customer_id')->where('b.id', $bookingId)->where('b.customer_id', $customerId)
            ->first(['b.id', 'b.status', 'c.email']);
        abort_unless($booking, 404);
        $throttle = $fresh ? 1 : 4;
        $link = $db->table('payos_payment_link')->where('booking_id', $bookingId)->orderByDesc('id')
            ->selectRaw('*, (last_synced_at IS NOT NULL AND last_synced_at > (CURRENT_TIMESTAMP - INTERVAL '.$throttle.' SECOND)) AS recent')->first();
        if ($link && !$link->recent && $this->needsSync($link, $booking->status)) {
            try {
                $this->sync($link, false);
            } catch (\Throwable $e) {
                Log::warning('payOS status check failed.', ['order_code' => $link->order_code, 'error' => $e->getMessage()]);
            }
            $link = $db->table('payos_payment_link')->find($link->id);
            $booking = $db->table('booking as b')->join('customer as c', 'c.id', '=', 'b.customer_id')->where('b.id', $bookingId)->first(['b.id', 'b.status', 'c.email']);
        }
        $confirmed = in_array($booking->status, ['confirmed', 'completed'], true);
        $mail = $confirmed ? app(\App\Services\LocalBookingConfirmationMailService::class)->status($bookingId) : ['status' => 'not_sent'];
        return [
            'link' => $link ? $this->present($link) : null, 'booking_status' => $booking->status,
            'email' => ['status' => $mail['status'] ?? 'not_sent', 'to' => \App\Services\LocalBookingDemoService::maskEmail((string) $booking->email)],
        ];
    }

    /** Admin (read-only): every payOS link of the booking plus any money that arrived after the order ended. */
    public function adminInfo(int $bookingId): array
    {
        $db = LocalBookingDemo::connection();
        abort_unless($db->table('booking')->where('id', $bookingId)->exists(), 404);
        $links = $db->table('payos_payment_link')->where('booking_id', $bookingId)->orderByDesc('id')->get()->map(fn($l) => [
            'order_code' => (string) $l->order_code, 'status' => $l->status, 'amount' => (int) $l->amount, 'amount_paid' => (int) $l->amount_paid,
            'description' => $l->description, 'created_at' => $l->created_at, 'last_synced_at' => $l->last_synced_at,
            'expires_at_utc' => gmdate('Y-m-d\TH:i:s\Z', (int) $l->expires_at_epoch),
        ])->all();
        $reconciliation = $db->table('booking_demo_reconciliation')->where('booking_id', $bookingId)->where('state', '!=', 'resolved')->count();
        return ['enabled' => $this->enabled(), 'links' => $links, 'open_reconciliation' => (int) $reconciliation];
    }

    /** Admin: ask payOS about the latest link now (missed webhook, tunnel down). Same safe path as the scheduler. */
    public function adminSync(int $bookingId): array
    {
        abort_unless($this->enabled(), 503, 'Thanh toán payOS chưa được bật.');
        $db = LocalBookingDemo::connection();
        $link = $db->table('payos_payment_link')->where('booking_id', $bookingId)->orderByDesc('id')->first();
        abort_unless($link, 404, 'Đơn này chưa có mã thanh toán payOS.');
        try {
            $this->sync($link, true);
        } catch (\Throwable $e) {
            Log::warning('payOS admin sync failed.', ['order_code' => $link->order_code, 'error' => $e->getMessage()]);
            abort(502, 'Chưa hỏi được payOS lúc này. Vui lòng thử lại sau ít phút.');
        }
        return $this->adminInfo($bookingId);
    }

    /** Applies payOS's authoritative state for one link. Safe to repeat: the notice ledger deduplicates. */
    public function sync(object $link, bool $sendMail = true): array
    {
        $data = $this->client->getPaymentLink((int) $link->order_code);
        if ((string) ($data['orderCode'] ?? '') !== (string) $link->order_code) throw new PayOSException('payOS trả về mã đơn khác.');
        $status = strtoupper((string) ($data['status'] ?? 'PENDING'));
        $paid = max(0, (int) ($data['amountPaid'] ?? 0));
        LocalBookingDemo::connection()->table('payos_payment_link')->where('id', $link->id)->update([
            'status' => substr($status, 0, 20), 'amount_paid' => $paid, 'payment_link_id' => $data['id'] ?? $link->payment_link_id,
            'last_synced_at' => DB::raw('CURRENT_TIMESTAMP'), 'updated_at' => DB::raw('CURRENT_TIMESTAMP'),
        ]);
        $result = null;
        if ($paid > 0) {
            // Partial/over payments become reconciliation records through the existing amount check.
            $result = $this->bookings->confirmGatewayPayment((int) $link->booking_id, (int) $link->payment_id,
                $paid.'.00', 'payos:'.$link->order_code.':'.$paid, 'payos', $sendMail);
        }
        return ['status' => $status, 'amount_paid' => $paid, 'result' => $result];
    }

    /** Scheduler safety net for customers who closed the page and for missed webhooks. */
    public function syncPending(int $limit = 50): array
    {
        if (!$this->enabled()) return ['checked' => 0, 'failed' => 0];
        $db = LocalBookingDemo::connection(); $now = $this->epoch();
        $links = $db->table('payos_payment_link as l')->join('booking as b', 'b.id', '=', 'l.booking_id')
            ->where(fn ($q) => $q->whereIn('l.status', self::ACTIVE)->where('l.expires_at_epoch', '>', $now - 86400)
                ->orWhere(fn ($q) => $q->where('l.status', 'PAID')->where('b.status', 'pending')))
            ->orderByRaw('l.last_synced_at IS NOT NULL, l.last_synced_at')->limit($limit)->get(['l.*']);
        $failed = 0;
        foreach ($links as $link) {
            try {
                $this->sync($link);
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('payOS scheduled sync failed.', ['order_code' => $link->order_code, 'error' => $e->getMessage()]);
            }
        }
        return ['checked' => $links->count(), 'failed' => $failed];
    }

    /**
     * Sends the confirmation email for payOS-paid bookings that never got one (customer closed the page, SMTP was down).
     * The delivery journal keeps it to one email per booking and stops after three failed attempts.
     */
    public function sendPendingEmails(int $limit = 10): array
    {
        if (!$this->enabled() || config('booking-demo.confirmation_mail_enabled') !== true) return ['checked' => 0, 'sent' => 0];
        $mail = app(\App\Services\LocalBookingConfirmationMailService::class);
        $ids = LocalBookingDemo::connection()->table('payos_payment_link as l')->join('booking as b', 'b.id', '=', 'l.booking_id')
            ->where('l.status', 'PAID')->whereIn('b.status', ['confirmed', 'completed'])->where('l.updated_at', '>', DB::raw('(CURRENT_TIMESTAMP - INTERVAL 3 DAY)'))
            ->orderByDesc('l.id')->limit(50)->pluck('b.id')->unique()->values();
        $checked = 0; $sent = 0;
        foreach ($ids as $id) {
            if ($checked >= $limit) break;
            if (!in_array($mail->status((int) $id)['status'] ?? '', ['not_sent', 'preparation_failed'], true)) continue;
            $checked++;
            if (($mail->deliver((int) $id)['status'] ?? '') === 'sent') $sent++;
        }
        return ['checked' => $checked, 'sent' => $sent];
    }

    /** Webhook: verify the payOS signature, then re-read the state from payOS before changing anything. */
    public function handleWebhook(array $payload): string
    {
        $data = $this->client->verifyWebhook($payload);
        if ($data === null) return 'invalid';
        $orderCode = (string) ($data['orderCode'] ?? '');
        if (!ctype_digit($orderCode)) return 'ignored';
        $link = LocalBookingDemo::connection()->table('payos_payment_link')->where('order_code', $orderCode)->first();
        if (!$link) return app(CarPayOSService::class)->handleOrderCode($orderCode) ? 'processed' : 'ignored'; // đơn thuê xe, hoặc cuộc gọi thử của payOS khi đăng ký webhook
        $this->sync($link);
        return 'processed';
    }

    /** Best effort when a customer cancels the booking: stop the QR from accepting money. */
    public function cancelActiveForBooking(int $bookingId): void
    {
        if (!$this->enabled()) return;
        $links = LocalBookingDemo::connection()->table('payos_payment_link')->where('booking_id', $bookingId)->whereIn('status', ['PENDING', 'PROCESSING'])->get();
        foreach ($links as $link) {
            if ($this->cancelQuietly((int) $link->order_code, 'Khách hủy đặt phòng')) {
                LocalBookingDemo::connection()->table('payos_payment_link')->where('id', $link->id)
                    ->update(['status' => 'CANCELLED', 'updated_at' => DB::raw('CURRENT_TIMESTAMP')]);
            }
        }
    }

    private function needsSync(object $link, string $bookingStatus): bool
    {
        if (in_array($link->status, self::ACTIVE, true)) return true;
        return $link->status === 'PAID' && $bookingStatus === 'pending';
    }

    private function cancelQuietly(int $orderCode, string $reason): bool
    {
        try {
            $this->client->cancelPaymentLink($orderCode, $reason);
            return true;
        } catch (\Throwable $e) {
            Log::notice('payOS link cancel skipped.', ['order_code' => $orderCode, 'error' => $e->getMessage()]);
            return false;
        }
    }

    private function present(object $link): array
    {
        return [
            'order_code' => (string) $link->order_code, 'status' => $link->status, 'amount' => (int) $link->amount,
            'amount_paid' => (int) $link->amount_paid, 'description' => $link->description,
            'checkout_url' => $link->checkout_url, 'qr_code' => $link->qr_code,
            'bank_bin' => $link->bank_bin ?? null, 'account_number' => $link->account_number ?? null, 'account_name' => $link->account_name ?? null,
            'expires_at_utc' => gmdate('Y-m-d\TH:i:s\Z', (int) $link->expires_at_epoch),
        ];
    }

    private static ?bool $receiverColumns = null;

    private function hasReceiverColumns(): bool
    {
        return self::$receiverColumns ??= \Illuminate\Support\Facades\Schema::connection(LocalBookingDemo::connection()->getName())->hasColumn('payos_payment_link', 'bank_bin');
    }

    private function wholeVnd(string $value): int
    {
        abort_unless(preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/D', $value, $m) === 1, 422, 'Số tiền đơn không hợp lệ.');
        abort_unless((int) ($m[2] ?? 0) === 0, 422, 'payOS chỉ nhận số tiền nguyên đồng; đơn này có phần lẻ. Vui lòng liên hệ hỗ trợ.');
        abort_unless((int) $m[1] >= 1, 422, 'Số tiền đơn phải lớn hơn 0.'); // payOS tự kiểm tra mức tối thiểu của nó
        return (int) $m[1];
    }

    private function newOrderCode(): int
    {
        $db = LocalBookingDemo::connection();
        do {
            $code = random_int(100_000_000_000, 999_999_999_999);
        } while ($db->table('payos_payment_link')->where('order_code', $code)->exists());
        return $code;
    }

    private function epoch(): int
    {
        return (int) LocalBookingDemo::connection()->selectOne('SELECT UNIX_TIMESTAMP() n')->n;
    }
}
