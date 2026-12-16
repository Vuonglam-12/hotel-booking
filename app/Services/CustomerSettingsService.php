<?php

namespace App\Services;

use App\Models\Customer;
use App\Support\CustomerSessions;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/** Cài đặt theo tài khoản: giao diện, thông báo, mặc định khi đặt/lập lịch, quyền riêng tư. */
class CustomerSettingsService
{
    public const DEFAULTS = [
        'motion' => 'system', 'language' => 'vi',
        'notifications' => ['trip_reminders' => true, 'offers' => false, 'product_news' => false],
        'defaults' => ['guests' => 2, 'pace' => 'moderate', 'food_restrictions' => []],
    ];

    public function ready(): bool { return Schema::hasTable('customer_setting'); }

    public function get(Customer $customer): array
    {
        $stored = $this->ready() ? json_decode((string) DB::table('customer_setting')->where('customer_id', $customer->id)->value('preferences'), true) : null;
        return $this->merge(self::DEFAULTS, is_array($stored) ? $stored : []);
    }

    public function save(Customer $customer, array $input): array
    {
        abort_unless($this->ready(), 503, 'Hệ thống chưa cập nhật cơ sở dữ liệu (php artisan migrate).');
        $data = validator($input, [
            'motion' => ['sometimes', Rule::in(['system', 'reduced'])], 'language' => ['sometimes', Rule::in(['vi', 'en'])],
            'notifications' => ['sometimes', 'array:trip_reminders,offers,product_news'], 'notifications.*' => ['boolean'],
            'defaults' => ['sometimes', 'array:guests,pace,food_restrictions'], 'defaults.guests' => ['integer', 'between:1,8'],
            'defaults.pace' => [Rule::in(['relaxed', 'moderate', 'packed'])],
            'defaults.food_restrictions' => ['array', 'max:10'], 'defaults.food_restrictions.*' => ['string', 'min:2', 'max:40'],
        ], ['defaults.guests.between' => 'Số khách mặc định từ 1 đến 8.', 'defaults.food_restrictions.max' => 'Tối đa 10 mục kiêng ăn.'])->validate();
        if (isset($data['defaults']['food_restrictions'])) {
            $data['defaults']['food_restrictions'] = array_values(array_unique(array_map(fn ($v) => trim($v), $data['defaults']['food_restrictions'])));
        }
        return DB::transaction(function () use ($customer, $data) {
            Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $merged = $this->merge($this->get($customer), $data);
            DB::table('customer_setting')->updateOrInsert(['customer_id' => $customer->id], ['preferences' => json_encode($merged, JSON_UNESCAPED_UNICODE)]);
            return $merged;
        });
    }

    /** Dữ liệu của chính khách (không có mật khẩu, token hay dữ liệu người khác). */
    public function export(Customer $customer): array
    {
        $id = (int) $customer->id;
        $rows = fn (string $table, array $cols, string $key = 'customer_id', int $limit = 500) => Schema::hasTable($table)
            ? DB::table($table)->where($key, $id)->orderByDesc('id')->limit($limit)->get($cols)->all() : [];
        $bookings = $rows('booking', ['id', 'hotel_id', 'check_in', 'check_out', 'num_guests', 'total_price', 'status', 'special_request', 'created_at']);
        $ids = array_column($bookings, 'id');
        return [
            'exported_at' => now()->toIso8601String(),
            'profile' => ['id' => $id, 'name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->phone, 'created_at' => (string) $customer->created_at],
            'settings' => $this->get($customer),
            'bookings' => $bookings,
            'payments' => $ids && Schema::hasTable('payment') ? DB::table('payment')->whereIn('booking_id', $ids)->get(['booking_id', 'amount', 'payment_method', 'payment_status', 'paid_at'])->all() : [],
            'reviews' => $rows('review', ['id', 'hotel_id', 'rating', 'comment', 'created_at']),
            'itineraries' => $rows('itinerary', ['id', 'title', 'location_id', 'start_date', 'end_date', 'status']),
            'wishlist' => $rows('wishlist', ['hotel_id', 'created_at'], 'customer_id', 500),
        ];
    }

    public function confirmPassword(Customer $customer, ?string $password): void
    {
        if (!is_string($password) || $password === '' || !Hash::check($password, (string) $customer->password_hash)) {
            throw new HttpResponseException(response()->json(['message' => 'Mật khẩu chưa đúng.', 'errors' => ['password' => ['Mật khẩu chưa đúng.']]], 422));
        }
    }

    public function revokeOthers(Customer $customer, ?int $currentTokenId): int
    {
        return DB::transaction(function () use ($customer, $currentTokenId) {
            Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            return CustomerSessions::revokeCustomerTokens($customer, $currentTokenId);
        });
    }

    public function deletionRequest(Customer $customer): ?array
    {
        if (!Schema::hasTable('account_deletion_request')) return null;
        $row = DB::table('account_deletion_request')->where('customer_id', $customer->id)->where('status', 'pending')->orderByDesc('id')->first(['id', 'status', 'requested_at']);
        return $row ? (array) $row : null;
    }

    public function requestDeletion(Customer $customer): array
    {
        abort_unless(Schema::hasTable('account_deletion_request'), 503, 'Hệ thống chưa cập nhật cơ sở dữ liệu (php artisan migrate).');
        return DB::transaction(function () use ($customer) {
            Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            if (!$this->deletionRequest($customer)) DB::table('account_deletion_request')->insert(['customer_id' => $customer->id, 'status' => 'pending']);
            return $this->deletionRequest($customer);
        });
    }

    public function cancelDeletion(Customer $customer): void
    {
        if (Schema::hasTable('account_deletion_request')) {
            DB::table('account_deletion_request')->where('customer_id', $customer->id)->where('status', 'pending')->update(['status' => 'cancelled', 'resolved_at' => now()]);
        }
    }

    private function merge(array $base, array $over): array
    {
        foreach ($over as $key => $value) {
            if (!array_key_exists($key, $base)) continue;
            $base[$key] = is_array($base[$key]) && !array_is_list($base[$key]) && is_array($value) ? $this->merge($base[$key], $value) : $value;
        }
        return $base;
    }
}
