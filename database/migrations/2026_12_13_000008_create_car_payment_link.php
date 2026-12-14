<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Additive only: mã thanh toán payOS của đơn thuê xe + ghi chú khi tiền về nhưng đơn không xác nhận được. */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('car_payment_link')) {
            Schema::create('car_payment_link', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->unsignedBigInteger('car_order_id')->index();
                $t->unsignedBigInteger('order_code')->unique('uq_car_payos_order_code');
                $t->string('payment_link_id', 64)->nullable();
                $t->unsignedBigInteger('amount');
                $t->string('description', 25);
                $t->string('checkout_url', 500);
                $t->text('qr_code');
                $t->string('status', 20)->default('PENDING')->index('idx_car_payos_status');
                $t->unsignedBigInteger('amount_paid')->default(0);
                $t->unsignedBigInteger('expires_at_epoch');
                $t->string('bank_bin', 10)->nullable();
                $t->string('account_number', 30)->nullable();
                $t->string('account_name', 100)->nullable();
                $t->timestamp('last_synced_at')->nullable();
                $t->timestamp('created_at')->useCurrent();
                $t->timestamp('updated_at')->useCurrent();
                $t->foreign('car_order_id')->references('id')->on('car_order')->restrictOnDelete();
            });
        }
        if (Schema::hasTable('car_order') && !Schema::hasColumn('car_order', 'payment_issue')) {
            Schema::table('car_order', fn (Blueprint $t) => $t->string('payment_issue', 200)->nullable()->after('paid_at'));
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive.
    }
};
