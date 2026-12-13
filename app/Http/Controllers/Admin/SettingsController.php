<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public function show()
    {
        $settings = SiteSettings::all();

        return response()->json($settings + ['bank_qr_url' => asset($settings['bank_qr'])])->header('Cache-Control', 'no-store');
    }

    public function bank(Request $request)
    {
        $this->assertReady();
        $data = $request->validate([
            'bank_name' => 'required|string|max:60',
            'bank_account_name' => 'required|string|max:80',
            'bank_account_number' => ['required', 'regex:/^[0-9A-Za-z]{4,30}$/D'],
            'qr' => 'nullable|file|image|mimes:png,jpg,jpeg,webp|max:2048',
        ], [
            'bank_name.required' => 'Bạn chưa nhập tên ngân hàng.',
            'bank_account_name.required' => 'Bạn chưa nhập tên chủ tài khoản.',
            'bank_account_number.required' => 'Bạn chưa nhập số tài khoản.',
            'bank_account_number.regex' => 'Số tài khoản gồm 4 đến 30 chữ số hoặc chữ cái, viết liền.',
            'qr.image' => 'Ảnh QR phải là ảnh PNG, JPG hoặc WEBP.',
            'qr.mimes' => 'Ảnh QR phải là ảnh PNG, JPG hoặc WEBP.',
            'qr.max' => 'Ảnh QR tối đa 2 MB.',
        ]);

        // Đổi tài khoản mà giữ ảnh cũ thì khách quét QR sẽ chuyển tiền nhầm chỗ.
        $current = SiteSettings::all();
        $accountChanged = $data['bank_account_number'] !== $current['bank_account_number'] || $data['bank_name'] !== $current['bank_name'];
        if ($accountChanged && !$request->hasFile('qr')) {
            throw ValidationException::withMessages(['qr' => 'Bạn đổi tài khoản thì cần tải ảnh QR mới, nếu không khách sẽ quét nhầm tài khoản cũ.']);
        }
        unset($data['qr']);
        if ($file = $request->file('qr')) {
            $name = 'qr-' . bin2hex(random_bytes(8)) . '.' . $file->extension();
            $file->move(public_path('image/payments'), $name);
            $data['bank_qr'] = 'image/payments/' . $name;
        }
        SiteSettings::put($data);

        return response()->json(['message' => 'Đã lưu tài khoản nhận tiền.', 'bank_qr_url' => asset(SiteSettings::all()['bank_qr'])]);
    }

    public function booking(Request $request)
    {
        $this->assertReady();
        SiteSettings::put($request->validate(
            ['hold_minutes' => ['required', 'integer', Rule::in(SiteSettings::HOLD_CHOICES)]],
            ['hold_minutes.*' => 'Thời gian giữ phòng không hợp lệ.']
        ));

        return response()->json(['message' => 'Đã lưu thời gian giữ phòng. Áp dụng cho đơn đặt từ bây giờ.']);
    }

    public function banner(Request $request)
    {
        $this->assertReady();
        $data = $request->validate([
            'banner_enabled' => 'required|boolean',
            'banner_title' => 'required|string|max:80',
            'banner_text' => 'nullable|string|max:200',
            'banner_button' => 'required|string|max:30',
        ], [
            'banner_title.required' => 'Bạn chưa nhập tiêu đề banner.',
            'banner_button.required' => 'Bạn chưa nhập chữ trên nút.',
        ]);
        $data['banner_enabled'] = $request->boolean('banner_enabled') ? '1' : '0';
        $data['banner_text'] ??= '';
        SiteSettings::put($data);

        return response()->json(['message' => $data['banner_enabled'] === '1' ? 'Đã lưu. Banner đang hiện ở trang chủ.' : 'Đã lưu. Banner đang tắt.']);
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string|max:4096',
            'new_password' => 'required|string|min:8|max:72|confirmed|different:current_password',
        ], [
            'current_password.required' => 'Bạn chưa nhập mật khẩu hiện tại.',
            'new_password.required' => 'Bạn chưa nhập mật khẩu mới.',
            'new_password.min' => 'Mật khẩu mới cần ít nhất 8 ký tự.',
            'new_password.max' => 'Mật khẩu mới tối đa 72 ký tự.',
            'new_password.confirmed' => 'Hai lần nhập mật khẩu mới không giống nhau.',
            'new_password.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
        ]);
        $admin = $request->user('admin');
        $key = 'admin-password-change:' . $admin->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['message' => 'Bạn đã thử quá nhiều lần. Vui lòng thử lại sau.'], 429);
        }
        $sessionId = $admin->currentAccessToken()->id;
        $changed = DB::transaction(function () use ($admin, $data, $sessionId) {
            $account = Customer::whereKey($admin->id)->lockForUpdate()->firstOrFail();
            if (!Hash::check($data['current_password'], $account->password_hash)) return false;
            $account->update(['password_hash' => Hash::make($data['new_password'])]);
            // Đăng xuất mọi nơi khác, giữ phiên đang dùng.
            $account->tokens()->where('id', '!=', $sessionId)->delete();
            if ($account->getConnection()->getSchemaBuilder()->hasTable('password_reset_tokens')) {
                DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [mb_strtolower($account->email)])->delete();
            }
            return true;
        });
        if (!$changed) {
            RateLimiter::hit($key, 900);
            return response()->json(['message' => 'Mật khẩu hiện tại không đúng.'], 422);
        }
        RateLimiter::clear($key);

        return response()->json(['message' => 'Đổi mật khẩu thành công.']);
    }

    private function assertReady(): void
    {
        abort_unless(SiteSettings::ready(), 503, 'Chưa tạo bảng cài đặt trong database.');
    }
}
