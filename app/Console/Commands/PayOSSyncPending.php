<?php

namespace App\Console\Commands;

use App\Services\Payments\PayOSBookingPaymentService;
use Illuminate\Console\Command;

final class PayOSSyncPending extends Command
{
    protected $signature = 'payos:sync-pending {--limit=50}';
    protected $description = 'Hỏi payOS trạng thái các mã thanh toán đang mở và tự xác nhận đơn đã nhận đủ tiền.';

    public function handle(PayOSBookingPaymentService $payos): int
    {
        if (!$payos->enabled()) {
            $this->line('payOS chưa bật (PAYOS_ENABLED / khóa trong .env); bỏ qua.');
            return self::SUCCESS;
        }
        $result = $payos->syncPending(max(1, min(200, (int) $this->option('limit'))));
        $this->line(now()->toDateTimeString().' payOS: đã kiểm tra '.$result['checked'].' mã, lỗi '.$result['failed'].'.');
        $cars = app(\App\Services\Payments\CarPayOSService::class)->syncPending();
        if ($cars['checked'] > 0) $this->line('Thuê xe: đã kiểm tra '.$cars['checked'].' mã, lỗi '.$cars['failed'].'.');
        $mail = $payos->sendPendingEmails();
        if ($mail['checked'] > 0) $this->line('Email xác nhận: thử gửi '.$mail['checked'].' đơn, gửi được '.$mail['sent'].'.');
        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
