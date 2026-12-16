<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin không còn duyệt đánh giá (người dùng chốt 13/12/2026): đánh giá đang "pending" được đăng,
 * rồi tính lại điểm trung bình của các khách sạn bị ảnh hưởng. Đánh giá "hidden" (Admin đã ẩn trước đó) giữ nguyên.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('review') || !Schema::hasColumn('review', 'status')) return;
        $hotels = DB::table('review')->where('status', 'pending')->whereNotNull('hotel_id')->distinct()->pluck('hotel_id');
        DB::table('review')->where('status', 'pending')->update(['status' => 'approved']);
        foreach ($hotels as $hotelId) {
            $avg = DB::table('review')->where('hotel_id', $hotelId)->where('status', 'approved')->avg('rating') ?? 0;
            DB::table('hotel')->where('id', $hotelId)->update(['avg_rating' => round((float) $avg, 1)]);
        }
    }

    public function down(): void
    {
        // Không hoàn tác: không biết review nào từng ở trạng thái chờ duyệt.
    }
};
