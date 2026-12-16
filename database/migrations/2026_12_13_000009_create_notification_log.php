<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Additive only: sổ ghi thư thông báo đã gửi (nhắc lịch, ưu đãi, tin mới) để không gửi trùng. */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('notification_log')) {
            Schema::create('notification_log', function (Blueprint $t) {
                $t->id();
                $t->integer('customer_id')->index();
                $t->string('kind', 30);
                $t->string('ref', 80);
                $t->timestamp('sent_at')->useCurrent();
                $t->unique(['customer_id', 'kind', 'ref'], 'uq_notification_once');
                $t->foreign('customer_id')->references('id')->on('customer')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive.
    }
};
