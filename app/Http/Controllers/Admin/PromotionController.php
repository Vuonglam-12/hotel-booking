<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PromotionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Quản lý mã giảm giá. Không xóa mã để lịch sử đơn luôn còn nguồn; muốn ngừng thì tạm dừng. */
class PromotionController extends Controller
{
    public function index(PromotionService $promotions)
    {
        $this->assertReady();
        $db = DB::connection();

        $query = $db->table('promotion as p')->orderByDesc('p.id');
        if (PromotionService::hasHotelColumn()) {
            $query->leftJoin('hotel as h', 'h.id', '=', 'p.hotel_id')->select('p.*', 'h.name as hotel_name');
        }

        return response()->json($query->get()->map(
            fn ($p) => (array) $p + ['used' => $promotions->uses($db, (int) $p->id), 'headline' => $promotions->present($p)['headline']]
        ));
    }

    public function store(Request $request)
    {
        $this->assertReady();
        $request->merge(['code' => PromotionService::normalize($request->input('code'))]);
        $code = $request->validate([
            'code' => ['required', 'regex:/^[A-Z0-9]{3,30}$/D', Rule::unique('promotion', 'code')],
        ], [
            'code.required' => 'Bạn chưa nhập mã.',
            'code.regex' => 'Mã gồm 3 đến 30 chữ cái không dấu hoặc số, viết liền.',
            'code.unique' => 'Mã này đã tồn tại.',
        ])['code'];
        $id = DB::table('promotion')->insertGetId($this->values($request) + ['code' => $code, 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['id' => $id, 'message' => 'Đã tạo mã ' . $code . '.'], 201);
    }

    /** Mã (code) không đổi được; các điều kiện đổi chỉ áp dụng cho đơn đặt sau đó. */
    public function update(Request $request, int $id)
    {
        $this->assertReady();
        abort_unless(DB::table('promotion')->where('id', $id)->exists(), 404, 'Không tìm thấy mã.');
        DB::table('promotion')->where('id', $id)->update($this->values($request) + ['updated_at' => now()]);

        return response()->json(['message' => 'Đã lưu thay đổi.']);
    }

    public function toggle(int $id)
    {
        $this->assertReady();
        $promotion = DB::table('promotion')->where('id', $id)->first();
        abort_unless($promotion, 404, 'Không tìm thấy mã.');
        DB::table('promotion')->where('id', $id)->update(['active' => !$promotion->active, 'updated_at' => now()]);

        return response()->json(['message' => $promotion->active ? 'Đã tạm dừng mã.' : 'Đã bật lại mã.']);
    }

    private function values(Request $request): array
    {
        $percent = $request->input('discount_type') === 'percent';
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'discount_type' => 'required|in:percent,amount',
            'discount_value' => $percent ? 'required|integer|between:1,100' : 'required|integer|between:1000,100000000',
            'max_discount' => 'nullable|integer|between:1000,100000000',
            'min_order' => 'nullable|integer|between:0,1000000000',
            'starts_on' => 'nullable|date_format:Y-m-d',
            'ends_on' => ['nullable', 'date_format:Y-m-d', ...($request->filled('starts_on') ? ['after_or_equal:starts_on'] : [])],
            'usage_limit' => 'nullable|integer|between:1,1000000',
            'first_booking_only' => 'sometimes|boolean',
            'hotel_id' => 'nullable|integer|exists:hotel,id',
        ], [
            'hotel_id.*' => 'Khách sạn đã chọn không còn tồn tại.',
            'name.required' => 'Bạn chưa nhập tên chương trình.',
            'discount_value.required' => 'Bạn chưa nhập mức giảm.',
            'discount_value.integer' => 'Mức giảm phải là số nguyên.',
            'discount_value.between' => $percent ? 'Phần trăm giảm từ 1 đến 100.' : 'Số tiền giảm từ 1.000đ đến 100.000.000đ.',
            'max_discount.*' => 'Giảm tối đa phải là số nguyên từ 1.000đ đến 100.000.000đ.',
            'min_order.*' => 'Đơn tối thiểu phải là số nguyên không âm.',
            'ends_on.after_or_equal' => 'Ngày hết hạn phải từ ngày bắt đầu trở đi.',
            'usage_limit.*' => 'Số lượt dùng phải là số nguyên từ 1.',
        ]);

        return [
            'name' => $data['name'],
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'max_discount' => $percent ? ($data['max_discount'] ?? null) : null,
            'min_order' => $data['min_order'] ?? 0,
            'starts_on' => $data['starts_on'] ?? null,
            'ends_on' => $data['ends_on'] ?? null,
            'usage_limit' => $data['usage_limit'] ?? null,
            'first_booking_only' => (bool) ($data['first_booking_only'] ?? false),
        ] + (PromotionService::hasHotelColumn() ? ['hotel_id' => $data['hotel_id'] ?? null] : []);
    }

    private function assertReady(): void
    {
        abort_unless(PromotionService::ready(), 503, 'Database chưa có bảng mã giảm giá. Cần chạy migration.');
    }
}
