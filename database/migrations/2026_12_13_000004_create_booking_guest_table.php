<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Additive only: contact details the guest enters in the checkout "Thông tin" step (one row per booking). */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('booking_guest')) {
            Schema::create('booking_guest', function (Blueprint $t) {
                $t->integer('booking_id')->primary();
                $t->string('last_name', 60);
                $t->string('given_name', 80);
                $t->string('email', 100);
                $t->string('phone', 24);
                $t->json('requests')->nullable();
                $t->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
                $t->foreign('booking_id')->references('id')->on('booking')->restrictOnDelete();
            });
        }
        if (!Schema::hasColumns('booking_guest', ['booking_id', 'last_name', 'given_name', 'email', 'phone', 'requests', 'updated_at'])) {
            throw new RuntimeException('Partial booking_guest schema requires inspection.');
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive.
    }
};
