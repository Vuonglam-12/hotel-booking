<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('flights:expire')->everyMinute()->withoutOverlapping(2);
        $schedule->command('notify:send reminders')->dailyAt('08:00')->timezone('Asia/Ho_Chi_Minh')->withoutOverlapping(30);
        $schedule->command('notify:send offers')->weeklyOn(1, '09:00')->timezone('Asia/Ho_Chi_Minh')->withoutOverlapping(30);
        $schedule->command('flights:sync')->everyFifteenMinutes()->withoutOverlapping(10)
            ->when(fn() => config('flights.official_adapter') !== null);
        // Chạy mỗi phút — check booking hết hạn
        $schedule->command('bookings:cancel-expired')->everyMinute()->withoutOverlapping(2)
            ->appendOutputTo(storage_path('logs/booking-expiry-scheduler.log'));
        // payOS: tự xác nhận đơn đã nhận đủ tiền khi khách đóng trang hoặc webhook không tới (chỉ chạy khi đã bật).
        $schedule->command('payos:sync-pending')->everyMinute()->withoutOverlapping(2)
            ->when(fn () => app(\App\Services\Payments\PayOSClient::class)->enabled())
            ->appendOutputTo(storage_path('logs/payos-sync.log'));
        $schedule->command('hotel-room-types:cleanup-assets')->hourly()->withoutOverlapping();
        $schedule->command('places:sync-sheet')->everyFifteenMinutes()->withoutOverlapping(10)
            ->appendOutputTo(storage_path('logs/place-sheet-sync.log'));
    }

    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}
