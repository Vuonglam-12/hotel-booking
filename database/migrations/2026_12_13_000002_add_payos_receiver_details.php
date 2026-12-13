<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Additive: who receives the money, as reported by payOS, so the payment page can show it next to the QR. */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('payos_payment_link')) return;
        Schema::table('payos_payment_link', function (Blueprint $t) {
            if (!Schema::hasColumn('payos_payment_link', 'bank_bin')) $t->string('bank_bin', 10)->nullable()->after('description');
            if (!Schema::hasColumn('payos_payment_link', 'account_number')) $t->string('account_number', 30)->nullable()->after('bank_bin');
            if (!Schema::hasColumn('payos_payment_link', 'account_name')) $t->string('account_name', 100)->nullable()->after('account_number');
        });
    }

    public function down(): void
    {
        // Receiver details are payment history; leave the columns in place.
    }
};
