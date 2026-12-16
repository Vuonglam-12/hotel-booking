<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Cài đặt do Admin chỉnh. Chưa lưu gì thì dùng mặc định bên dưới, nên website chạy như cũ. */
final class SiteSettings
{
    public const HOLD_CHOICES = [10, 15, 30, 60, 120, 360, 1440];

    public static function defaults(): array
    {
        return [
            'bank_name' => 'MB Bank',
            'bank_account_name' => 'NGUYEN TRAN QUOC ANH',
            'bank_account_number' => '98833066778899',
            'bank_qr' => 'image/payments/mb-transfer-qr.png',
            'hold_minutes' => (string) config('booking-demo.hold_minutes', 10),
            'banner_enabled' => '0',
            'banner_title' => 'Đặt phòng tiết kiệm hơn',
            'banner_text' => 'Nhập mã giảm giá khi đặt phòng để được trừ thẳng vào tổng tiền.',
            'banner_button' => 'Xem mã giảm giá',
        ];
    }

    public static function ready(): bool
    {
        return SchemaMemo::hasTable('site_setting');
    }

    public static function all(): array
    {
        $saved = self::ready() ? DB::table('site_setting')->pluck('value', 'name')->all() : [];

        return array_map('strval', array_merge(self::defaults(), array_intersect_key($saved, self::defaults())));
    }

    /** Số phút giữ phòng chờ thanh toán, chỉ áp dụng cho đơn tạo sau khi đổi. */
    public static function holdMinutes(): int
    {
        return max(1, (int) self::all()['hold_minutes']);
    }

    public static function put(array $values): void
    {
        foreach (array_intersect_key($values, self::defaults()) as $name => $value) {
            DB::table('site_setting')->updateOrInsert(['name' => $name], ['value' => (string) $value, 'updated_at' => now()]);
        }
    }
}
