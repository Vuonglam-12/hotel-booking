<?php

namespace App\Console\Commands;

use App\Services\LocalBookingConfirmationMailService;
use App\Services\LocalBookingDemoService;
use App\Support\LocalBookingDemo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** Why did (or didn't) the confirmation email go out? Never prints the SMTP password. */
final class BookingMailStatus extends Command
{
    protected $signature = 'booking:mail-status {booking? : Mã đơn đặt phòng cần xem}
        {--send : Gửi email xác nhận cho đơn này ngay (nếu nhật ký cho phép)}
        {--reset-journal : Xóa nhật ký gửi của đơn để gửi lại (chỉ dùng khi chắc email chưa tới)}
        {--test= : Gửi một thư thử tới địa chỉ này để kiểm tra cấu hình SMTP}';
    protected $description = 'Kiểm tra cấu hình và trạng thái gửi email xác nhận đặt phòng.';

    public function handle(LocalBookingConfirmationMailService $mail, LocalBookingDemoService $bookings): int
    {
        if (!app()->environment(['local', 'testing'])) { $this->error('Lệnh này chỉ chạy ở môi trường local.'); return self::FAILURE; }
        $mailer = (string) config('mail.default'); $cfg = (array) config('mail.mailers.'.$mailer, []);
        $enabled = config('booking-demo.confirmation_mail_enabled') === true;
        $this->line('Gửi email xác nhận: '.($enabled ? 'BẬT' : 'TẮT (BOOKING_CONFIRMATION_MAIL=false hoặc APP_ENV không phải local)'));
        $this->line('Mailer (MAIL_MAILER): '.$mailer.(in_array($mailer, ['log', 'array'], true) ? '  ← thư chỉ được ghi vào log/bộ nhớ, KHÔNG gửi ra ngoài' : ''));
        if (($cfg['transport'] ?? '') === 'smtp') {
            $this->line('SMTP: '.($cfg['host'] ?? '?').':'.($cfg['port'] ?? '?').' · mã hóa '.(($cfg['encryption'] ?? null) ?: 'không').' · tài khoản '.($cfg['username'] ? 'đã khai báo' : 'CHƯA khai báo').' · mật khẩu '.(($cfg['password'] ?? '') !== '' ? 'đã khai báo' : 'CHƯA khai báo'));
        }
        $this->line('Người gửi (MAIL_FROM_ADDRESS): '.config('mail.from.address'));
        if ($to = $this->option('test')) {
            try {
                Mail::raw('Đây là thư thử từ hệ thống Angel. Nếu bạn đọc được thư này, cấu hình gửi email đang hoạt động.', fn ($m) => $m->to($to)->subject('Angel · thư thử'));
                $this->info('Đã gửi thư thử tới '.$to.'. Kiểm tra cả mục Spam.');
            } catch (\Throwable $e) { $this->error('Gửi thư thử THẤT BẠI: '.get_class($e).' — '.\Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $e->getMessage()), 300)); return self::FAILURE; }
        }
        $id = (int) $this->argument('booking');
        if ($id < 1) return self::SUCCESS;
        if (!LocalBookingDemo::enabled()) { $this->error('Chế độ đặt phòng local chưa bật.'); return self::FAILURE; }
        $row = LocalBookingDemo::connection()->table('booking as b')->join('customer as c', 'c.id', '=', 'b.customer_id')->where('b.id', $id)->first(['b.status', 'c.email']);
        if (!$row) { $this->error('Không có đơn #'.$id); return self::FAILURE; }
        $valid = filter_var($row->email, FILTER_VALIDATE_EMAIL) !== false;
        $this->line('Đơn #'.$id.': '.$row->status.' · email khách '.LocalBookingDemoService::maskEmail((string) $row->email).($valid ? '' : '  ← KHÔNG hợp lệ nên không gửi được'));
        if ($this->option('reset-journal')) {
            if ($mail->resetJournal($id)) $this->warn('Đã xóa nhật ký gửi của đơn #'.$id.'.');
        }
        $state = $mail->status($id);
        $this->line('Nhật ký gửi: '.($state['status'] ?? '?').(isset($state['smtp_stage']) ? ' · giai đoạn '.$state['smtp_stage'] : '').(isset($state['smtp_code']) ? ' · mã SMTP '.$state['smtp_code'] : '').(isset($state['sent_at']) ? ' · lúc '.$state['sent_at'] : ''));
        if ($this->option('send')) {
            $result = $bookings->sendConfirmationEmail($id);
            $this->line('Kết quả gửi: '.$result['status'].' → '.$result['to']);
        } elseif (in_array($state['status'] ?? '', ['preparation_failed', 'uncertain'], true)) {
            $this->line('Gợi ý: sửa cấu hình rồi chạy lại với --send (hoặc --reset-journal --send nếu chắc chắn email chưa tới). Chi tiết lỗi: storage/logs/laravel.log.');
        }
        return self::SUCCESS;
    }
}
