<?php

return [
    // Thư nhắc lịch / ưu đãi / tin mới theo Cài đặt của khách. Mặc định bật khi chạy local (giống thư xác nhận đặt phòng).
    'mail_enabled' => env('NOTIFICATION_MAIL', env('APP_ENV') === 'local'),
    'remind_days_before' => 1,
    'offers_per_mail' => 5,
];
