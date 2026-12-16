<?php

namespace App\Services\Payments;

use App\Models\Customer;
use App\Services\CarRentalService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Thanh toán QR payOS cho đơn thuê xe (dùng lại PayOSClient; bảng riêng car_payment_link). */
final class CarPayOSService
{
    private const ACTIVE = ['PENDING', 'PROCESSING', 'UNDERPAID'];

    public function __construct(private PayOSClient $client, private CarRentalService $cars) {}

    public function enabled(): bool { return $this->client->enabled(); }

    private function epoch(): int { return (int) DB::selectOne('SELECT UNIX_TIMESTAMP() n')->n; }

    private function newOrderCode(): int
    {
        do {
            $code = random_int(100_000_000_000, 999_999_999_999);
            $taken = DB::table('car_payment_link')->where('order_code', $code)->exists()
                || (DB::getSchemaBuilder()->hasTable('payos_payment_link') && DB::table('payos_payment_link')->where('order_code', $code)->exists());
        } while ($taken);
        return $code;
    }

    private function present(object $l): array
    {
        return ['order_code' => (string) $l->order_code, 'status' => $l->status, 'amount' => (int) $l->amount, 'amount_paid' => (int) $l->amount_paid, 'description' => $l->description,
            'qr_code' => $l->qr_code, 'bank_bin' => $l->bank_bin, 'account_number' => $l->account_number, 'account_name' => $l->account_name,
            'expires_at_utc' => gmdate('Y-m-d\TH:i:s\Z', (int) $l->expires_at_epoch)];
    }

    private function expiresEpoch(array $order): int
    {
        return CarbonImmutable::parse($order['expires_at'], CarRentalService::TZ)->getTimestamp();
    }

    public function linkFor(int $orderId, Customer $customer, ?string $origin = null): array
    {
        abort_unless($this->enabled(), 503, 'Thanh toán payOS chưa được bật.');
        $order = $this->cars->order($orderId, (int) $customer->id);
        abort_unless($order['status'] === 'pending', 409, 'Đơn không còn chờ thanh toán.');
        $now = $this->epoch();
        $active = DB::table('car_payment_link')->where('car_order_id', $orderId)->whereIn('status', self::ACTIVE)->orderByDesc('id')->first();
        if ($active && (int) $active->expires_at_epoch > $now + 30) return $this->present($active);
        $expires = $this->expiresEpoch($order);
        abort_unless($expires > $now + 60, 409, 'Thời gian giữ xe sắp hết. Vui lòng đặt lại để thanh toán.');
        $amount = (int) $order['total_price'];
        $code = $this->newOrderCode();
        $base = rtrim((string) (config('services.payos.return_base_url') ?: $origin ?: config('app.url')), '/');
        $page = $base.'/car-rentals/orders/'.$orderId;
        $description = 'Thanh toan thue xe'; // 18 ký tự, không dấu (payOS tối đa 25)
        $data = $this->client->createPaymentLink(['orderCode' => $code, 'amount' => $amount, 'description' => $description, 'returnUrl' => $page.'?payos=return', 'cancelUrl' => $page.'?payos=cancel',
            'expiredAt' => $expires, 'items' => [['name' => mb_substr('Thuê xe #'.$orderId.' - '.$order['vehicle_name'], 0, 100), 'quantity' => 1, 'price' => $amount]]]);
        if ((string) ($data['orderCode'] ?? '') !== (string) $code || (int) ($data['amount'] ?? -1) !== $amount || !filled($data['checkoutUrl'] ?? null) || !filled($data['qrCode'] ?? null)) {
            throw new PayOSException('payOS trả về liên kết không khớp đơn hàng.');
        }
        $id = DB::transaction(function () use ($orderId, $code, $amount, $description, $data, $expires) {
            DB::table('car_order')->where('id', $orderId)->lockForUpdate()->first();
            return DB::table('car_payment_link')->insertGetId(['car_order_id' => $orderId, 'order_code' => $code, 'payment_link_id' => $data['paymentLinkId'] ?? null, 'amount' => $amount,
                'description' => $description, 'checkout_url' => $data['checkoutUrl'], 'qr_code' => $data['qrCode'], 'status' => strtoupper((string) ($data['status'] ?? 'PENDING')),
                'expires_at_epoch' => $expires, 'bank_bin' => isset($data['bin']) ? substr((string) $data['bin'], 0, 10) : null,
                'account_number' => isset($data['accountNumber']) ? substr((string) $data['accountNumber'], 0, 30) : null, 'account_name' => isset($data['accountName']) ? mb_substr((string) $data['accountName'], 0, 100) : null]);
        });
        if ($active) { try { $this->client->cancelPaymentLink((int) $active->order_code, 'Thay bằng mã mới'); } catch (\Throwable) {} }
        return $this->present(DB::table('car_payment_link')->find($id));
    }

    /** Trạng thái cho trang đơn: đọc bảng của mình, chỉ hỏi payOS khi kết quả cũ (ngắn hơn ngay sau khi khách quay lại từ payOS). */
    public function statusFor(int $orderId, Customer $customer, bool $fresh = false): array
    {
        abort_unless($this->enabled(), 503, 'Thanh toán payOS chưa được bật.');
        $order = $this->cars->order($orderId, (int) $customer->id);
        $throttle = $fresh ? 1 : 4;
        $link = DB::table('car_payment_link')->where('car_order_id', $orderId)->orderByDesc('id')
            ->selectRaw('*, (last_synced_at IS NOT NULL AND last_synced_at > (CURRENT_TIMESTAMP - INTERVAL '.$throttle.' SECOND)) AS recent')->first();
        if ($link && !$link->recent && (in_array($link->status, self::ACTIVE, true) || ($link->status === 'PAID' && $order['status'] === 'pending'))) {
            try { $this->sync($link); } catch (\Throwable $e) { Log::warning('payOS car status check failed.', ['order_code' => $link->order_code, 'error' => $e->getMessage()]); }
            $link = DB::table('car_payment_link')->find($link->id);
            $order = $this->cars->order($orderId, (int) $customer->id);
        }
        return ['link' => $link ? $this->present($link) : null, 'order_status' => $order['status'], 'payment_issue' => $order['payment_issue'] ?? null];
    }

    public function sync(object $link): array
    {
        $data = $this->client->getPaymentLink((int) $link->order_code);
        if ((string) ($data['orderCode'] ?? '') !== (string) $link->order_code) throw new PayOSException('payOS trả về mã đơn khác.');
        $status = strtoupper((string) ($data['status'] ?? 'PENDING'));
        $paid = max(0, (int) ($data['amountPaid'] ?? 0));
        DB::table('car_payment_link')->where('id', $link->id)->update(['status' => substr($status, 0, 20), 'amount_paid' => $paid, 'payment_link_id' => $data['id'] ?? $link->payment_link_id,
            'last_synced_at' => DB::raw('CURRENT_TIMESTAMP'), 'updated_at' => DB::raw('CURRENT_TIMESTAMP')]);
        if ($paid > 0) $this->cars->confirmPaid((int) $link->car_order_id, $paid);
        return ['status' => $status, 'amount_paid' => $paid];
    }

    public function syncPending(int $limit = 50): array
    {
        if (!$this->enabled() || !DB::getSchemaBuilder()->hasTable('car_payment_link')) return ['checked' => 0, 'failed' => 0];
        $now = $this->epoch();
        $links = DB::table('car_payment_link as l')->join('car_order as o', 'o.id', '=', 'l.car_order_id')
            ->where(fn ($q) => $q->whereIn('l.status', self::ACTIVE)->where('l.expires_at_epoch', '>', $now - 86400)->orWhere(fn ($q) => $q->where('l.status', 'PAID')->where('o.status', 'pending')))
            ->orderByRaw('l.last_synced_at IS NOT NULL, l.last_synced_at')->limit($limit)->get(['l.*']);
        $failed = 0;
        foreach ($links as $link) { try { $this->sync($link); } catch (\Throwable $e) { $failed++; Log::warning('payOS car scheduled sync failed.', ['order_code' => $link->order_code, 'error' => $e->getMessage()]); } }
        return ['checked' => $links->count(), 'failed' => $failed];
    }

    /** Webhook đã được xác thực chữ ký ở nơi gọi: hỏi lại payOS rồi cập nhật. Trả true nếu mã thuộc đơn thuê xe. */
    public function handleOrderCode(string $orderCode): bool
    {
        if (!DB::getSchemaBuilder()->hasTable('car_payment_link')) return false;
        $link = DB::table('car_payment_link')->where('order_code', $orderCode)->first();
        if (!$link) return false;
        $this->sync($link);
        return true;
    }
}
