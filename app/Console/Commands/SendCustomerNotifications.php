<?php

namespace App\Console\Commands;

use App\Services\CustomerNotifier;
use Illuminate\Console\Command;

final class SendCustomerNotifications extends Command
{
    protected $signature = 'notify:send {what : reminders | offers | news} {--title= : (news) tiêu đề} {--body= : (news) nội dung} {--key= : (news) mã bản tin để không gửi lặp} {--dry-run : (news) chỉ đếm người nhận}';
    protected $description = 'Gửi thư nhắc lịch / ưu đãi / tin mới theo Cài đặt thông báo của khách (cần NOTIFICATION_MAIL=true hoặc APP_ENV=local).';

    public function handle(CustomerNotifier $n): int
    {
        if (!$n->enabled()) { $this->warn('Thư thông báo đang tắt (NOTIFICATION_MAIL) hoặc chưa chạy migrate.'); return self::SUCCESS; }
        $what = (string) $this->argument('what');
        if ($what === 'reminders') $this->info('Đã gửi '.$n->sendReminders().' thư nhắc lịch.');
        elseif ($what === 'offers') $this->info('Đã gửi '.$n->sendOffers().' thư ưu đãi.');
        elseif ($what === 'news') {
            if (!$this->option('title') || !$this->option('body')) { $this->error('Cần --title và --body.'); return self::FAILURE; }
            $count = $n->sendNews((string) ($this->option('key') ?: md5($this->option('title'))), (string) $this->option('title'), (string) $this->option('body'), (bool) $this->option('dry-run'));
            $this->info(($this->option('dry-run') ? 'Sẽ gửi tới ' : 'Đã gửi tới ').$count.' khách đã bật tin tính năng mới.');
        } else { $this->error('Chọn reminders, offers hoặc news.'); return self::FAILURE; }
        return self::SUCCESS;
    }
}
