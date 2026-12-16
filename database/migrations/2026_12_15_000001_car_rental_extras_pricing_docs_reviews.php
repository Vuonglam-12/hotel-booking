<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Additive only: tùy chọn thêm, phụ thu theo thời điểm, giấy tờ người thuê, đánh giá xe. */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('car_extra')) {
            Schema::create('car_extra', function (Blueprint $t) {
                $t->id();
                $t->string('code', 30)->unique();
                $t->string('name', 80);
                $t->string('description', 200)->nullable();
                $t->unsignedInteger('price');
                $t->string('per', 8)->default('day');               // day | order
                $t->unsignedTinyInteger('max_qty')->default(1);
                $t->boolean('active')->default(true);
                $t->unsignedSmallInteger('sort')->default(0);
            });
            DB::table('car_extra')->insert([
                ['code' => 'child_seat', 'name' => 'Ghế ngồi cho trẻ em', 'description' => 'Ghế an toàn cho bé dưới 12 tuổi', 'price' => 30000, 'per' => 'day', 'max_qty' => 3, 'active' => 1, 'sort' => 1],
                ['code' => 'insurance', 'name' => 'Bảo hiểm thân vỏ', 'description' => 'Giảm mức bồi thường khi xe va quệt, trầy xước', 'price' => 80000, 'per' => 'day', 'max_qty' => 1, 'active' => 1, 'sort' => 2],
                ['code' => 'delivery', 'name' => 'Giao/nhận xe tận nơi', 'description' => 'Nhân viên giao xe tại khách sạn hoặc địa chỉ bạn chọn', 'price' => 100000, 'per' => 'order', 'max_qty' => 1, 'active' => 1, 'sort' => 3],
                ['code' => 'wifi', 'name' => 'Thiết bị phát WiFi di động', 'description' => 'Kết nối internet trong suốt chuyến đi', 'price' => 40000, 'per' => 'day', 'max_qty' => 1, 'active' => 1, 'sort' => 4],
            ]);
        }
        if (!Schema::hasTable('car_price_rule')) {
            Schema::create('car_price_rule', function (Blueprint $t) {
                $t->id();
                $t->string('name', 80);
                $t->string('kind', 10);                              // weekend | range
                $t->unsignedSmallInteger('percent');                 // phụ thu % trên giá thuê một ngày
                $t->date('starts_on')->nullable();
                $t->date('ends_on')->nullable();
                $t->boolean('active')->default(true);
            });
            DB::table('car_price_rule')->insert([
                ['name' => 'Cuối tuần (T7, CN)', 'kind' => 'weekend', 'percent' => 10, 'starts_on' => null, 'ends_on' => null, 'active' => 1],
                ['name' => 'Cao điểm Tết Nguyên đán 2027', 'kind' => 'range', 'percent' => 30, 'starts_on' => '2027-02-04', 'ends_on' => '2027-02-14', 'active' => 1],
                ['name' => 'Cao điểm Giáng sinh – Tết Dương lịch', 'kind' => 'range', 'percent' => 20, 'starts_on' => '2026-12-24', 'ends_on' => '2027-01-02', 'active' => 1],
            ]);
        }
        if (Schema::hasTable('car_order')) {
            Schema::table('car_order', function (Blueprint $t) {
                if (!Schema::hasColumn('car_order', 'surcharge_total')) $t->unsignedInteger('surcharge_total')->default(0);
                if (!Schema::hasColumn('car_order', 'extras_total')) $t->unsignedInteger('extras_total')->default(0);
            });
        }
        if (!Schema::hasTable('car_order_extra')) {
            Schema::create('car_order_extra', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('car_order_id')->index();
                $t->string('code', 30);
                $t->string('name', 80);
                $t->unsignedTinyInteger('quantity');
                $t->unsignedInteger('unit_price');
                $t->string('per', 8);
                $t->unsignedInteger('amount');
                $t->foreign('car_order_id')->references('id')->on('car_order')->cascadeOnDelete();
            });
        }
        if (!Schema::hasTable('car_order_document')) {
            Schema::create('car_order_document', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('car_order_id')->index();
                $t->string('kind', 10);                              // license | id
                $t->string('path', 200);
                $t->string('original_name', 150);
                $t->string('mime', 60);
                $t->string('status', 10)->default('pending');        // pending | approved | rejected
                $t->string('note', 200)->nullable();
                $t->timestamp('created_at')->useCurrent();
                $t->foreign('car_order_id')->references('id')->on('car_order')->cascadeOnDelete();
            });
        }
        if (!Schema::hasTable('car_review')) {
            Schema::create('car_review', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('car_order_id')->unique();
                $t->integer('customer_id')->index();
                $t->unsignedBigInteger('vehicle_id')->index();
                $t->unsignedTinyInteger('rating');
                $t->string('comment', 500)->nullable();
                $t->timestamp('created_at')->useCurrent();
                $t->foreign('car_order_id')->references('id')->on('car_order')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive.
    }
};
