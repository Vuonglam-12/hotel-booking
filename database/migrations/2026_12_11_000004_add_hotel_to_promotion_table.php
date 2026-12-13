<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Voucher riêng của một khách sạn. Bỏ trống thì mã dùng cho mọi khách sạn như trước. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('promotion', function (Blueprint $table) {
            $table->integer('hotel_id')->nullable()->after('name'); // hotel.id là INT có dấu
            $table->foreign('hotel_id')->references('id')->on('hotel')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('promotion', function (Blueprint $table) {
            $table->dropForeign(['hotel_id']);
            $table->dropColumn('hotel_id');
        });
    }
};
