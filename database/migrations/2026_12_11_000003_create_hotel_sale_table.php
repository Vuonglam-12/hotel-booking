<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hotel_sale', function (Blueprint $table) {
            $table->id();
            // Mỗi khách sạn một đợt giảm giá; sửa thì ghi đè đợt cũ.
            $table->integer('hotel_id')->unique();
            $table->unsignedTinyInteger('percent');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();
            $table->foreign('hotel_id')->references('id')->on('hotel')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_sale');
    }
};
