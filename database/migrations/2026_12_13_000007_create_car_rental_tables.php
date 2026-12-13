<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Additive only: đội xe cho thuê và đơn thuê xe. */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('car_vehicle')) {
            Schema::create('car_vehicle', function (Blueprint $t) {
                $t->id();
                $t->integer('location_id')->index();
                $t->string('name', 120);
                $t->string('brand', 60)->nullable();
                $t->string('category', 20);                       // economy | sedan | suv | mpv | van
                $t->unsignedTinyInteger('seats');
                $t->unsignedTinyInteger('luggage')->default(2);
                $t->string('transmission', 12)->default('automatic'); // manual | automatic
                $t->string('fuel', 12)->default('petrol');            // petrol | diesel | hybrid | electric
                $t->json('features')->nullable();
                $t->string('image_url', 500)->nullable();
                $t->unsignedInteger('price_per_day');                 // VND, tự lái
                $t->unsignedInteger('driver_price_per_day')->nullable(); // phụ phí tài xế / ngày; null = không có tài xế
                $t->unsignedInteger('deposit')->default(0);           // cọc khi nhận xe (tự lái)
                $t->unsignedSmallInteger('quantity')->default(1);     // số xe cùng loại trong đội
                $t->string('status', 12)->default('active');          // active | inactive
                $t->timestamp('created_at')->useCurrent();
                $t->foreign('location_id')->references('id')->on('location')->restrictOnDelete();
            });
        }
        if (!Schema::hasTable('car_order')) {
            Schema::create('car_order', function (Blueprint $t) {
                $t->id();
                $t->integer('customer_id')->index();
                $t->unsignedBigInteger('vehicle_id')->index();
                $t->string('journey_type', 12);                       // self-drive | with-driver
                $t->string('pickup_location', 160);
                $t->string('dropoff_location', 160);
                $t->dateTime('pickup_at');
                $t->dateTime('dropoff_at');
                $t->unsignedTinyInteger('days');
                $t->unsignedInteger('unit_price');
                $t->unsignedInteger('driver_fee')->default(0);
                $t->unsignedInteger('total_price');
                $t->unsignedInteger('deposit')->default(0);
                $t->string('status', 12)->default('pending');         // pending | confirmed | cancelled | expired | completed
                $t->dateTime('expires_at')->nullable();
                $t->string('contact_name', 120);
                $t->string('contact_phone', 24);
                $t->string('contact_email', 100)->nullable();
                $t->string('note', 300)->nullable();
                $t->dateTime('paid_at')->nullable();
                $t->timestamp('created_at')->useCurrent();
                $t->index(['vehicle_id', 'status', 'pickup_at', 'dropoff_at'], 'idx_car_order_overlap');
                $t->foreign('customer_id')->references('id')->on('customer')->restrictOnDelete();
                $t->foreign('vehicle_id')->references('id')->on('car_vehicle')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive.
    }
};
