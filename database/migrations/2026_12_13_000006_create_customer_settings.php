<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Additive only: tùy chọn tài khoản khách (cài đặt) và yêu cầu xóa tài khoản. */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('customer_setting')) {
            Schema::create('customer_setting', function (Blueprint $t) {
                $t->integer('customer_id')->primary();
                $t->json('preferences');
                $t->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
                $t->foreign('customer_id')->references('id')->on('customer')->cascadeOnDelete();
            });
        }
        if (!Schema::hasTable('account_deletion_request')) {
            Schema::create('account_deletion_request', function (Blueprint $t) {
                $t->id();
                $t->integer('customer_id')->index();
                $t->string('status', 20)->default('pending'); // pending | cancelled | done
                $t->timestamp('requested_at')->useCurrent();
                $t->timestamp('resolved_at')->nullable();
                $t->foreign('customer_id')->references('id')->on('customer')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive.
    }
};
