<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Additive only: one row per payOS payment link created for a booking payment attempt. */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('payos_payment_link')) {
            Schema::create('payos_payment_link', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->integer('booking_id');
                $t->integer('payment_id');
                $t->unsignedBigInteger('order_code')->unique('uq_payos_order_code');
                $t->string('payment_link_id', 64)->nullable();
                $t->unsignedBigInteger('amount');
                $t->string('description', 25);
                $t->string('checkout_url', 500);
                $t->text('qr_code');
                // PENDING, PROCESSING, UNDERPAID, PAID, CANCELLED, EXPIRED, FAILED (payOS statuses).
                $t->string('status', 20)->default('PENDING')->index('idx_payos_status');
                $t->unsignedBigInteger('amount_paid')->default(0);
                $t->unsignedBigInteger('expires_at_epoch');
                $t->timestamp('last_synced_at')->nullable();
                $t->timestamp('created_at')->useCurrent();
                $t->timestamp('updated_at')->useCurrent();
                $t->index(['payment_id', 'status'], 'idx_payos_payment_status');
                $t->foreign('booking_id')->references('id')->on('booking')->restrictOnDelete();
                $t->foreign('payment_id')->references('id')->on('payment')->restrictOnDelete();
            });
        }
        if (!Schema::hasColumns('payos_payment_link', ['id', 'booking_id', 'payment_id', 'order_code', 'payment_link_id', 'amount',
            'description', 'checkout_url', 'qr_code', 'status', 'amount_paid', 'expires_at_epoch', 'last_synced_at'])) {
            throw new RuntimeException('Partial payos_payment_link schema requires inspection.');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payos_payment_link') && DB::table('payos_payment_link')->exists()) {
            throw new RuntimeException('payOS payment history must be preserved; use a forward migration.');
        }
        Schema::dropIfExists('payos_payment_link');
    }
};
