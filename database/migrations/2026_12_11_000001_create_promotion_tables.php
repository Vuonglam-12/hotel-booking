<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Mã giảm giá và mức giảm đã chốt của từng đơn. Chỉ thêm bảng mới, không sửa dữ liệu cũ. */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('promotion', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->string('discount_type', 10); // percent | amount
            $table->decimal('discount_value', 12, 2);
            $table->decimal('max_discount', 12, 2)->nullable();
            $table->decimal('min_order', 12, 2)->default(0);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->boolean('first_booking_only')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('booking_promotion', function (Blueprint $table) {
            $table->id();
            $table->integer('booking_id')->unique(); // booking.id là INT có dấu
            $table->unsignedBigInteger('promotion_id');
            $table->string('code', 30);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2);
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('booking_id')->references('id')->on('booking')->cascadeOnDelete();
            $table->foreign('promotion_id')->references('id')->on('promotion')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_promotion');
        Schema::dropIfExists('promotion');
    }
};
