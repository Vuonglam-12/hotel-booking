<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Until now a customer could hold only ONE active order per hotel + exact dates, whatever the room type (index
 * uq_booking_active). That blocked "Deluxe and Suite for the same stay" and "one more room after I paid".
 *
 * The index keeps its name, its five columns and its uniqueness. Only the generated key changes: it is 1 as before
 * (every existing row, legacy and V2 inserts) unless the order carries a `duplicate_scope`. The demo booking flow sets the scope to
 * its room type while the order is unpaid (so an unpaid duplicate of the same type is still refused by the database)
 * and to 1,000,000,000 + the order's id once it is paid (so paid orders never block further ones).
 */
return new class extends Migration {
    public function up(): void
    {
        $db = DB::connection($this->getConnection());
        if ($db->getDriverName() !== 'mysql') throw new RuntimeException('This migration requires MySQL 8.');
        if (!$db->getSchemaBuilder()->hasColumn('booking', 'active_duplicate_key')) throw new RuntimeException('Run 2026_10_12_000005_replace_booking_status_unique first.');
        if ($db->getSchemaBuilder()->hasColumn('booking', 'duplicate_scope')) return; // already applied
        // One atomic ALTER: the uniqueness is never absent.
        $db->statement("ALTER TABLE booking DROP INDEX uq_booking_active, DROP COLUMN active_duplicate_key,
            ADD COLUMN duplicate_scope BIGINT UNSIGNED NULL,
            ADD COLUMN active_duplicate_key BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status IN ('pending','confirmed') THEN COALESCE(duplicate_scope + 1, 1) ELSE NULL END) STORED,
            ADD UNIQUE INDEX uq_booking_active (customer_id,hotel_id,check_in,check_out,active_duplicate_key)");
    }

    public function down(): void
    {
        $db = DB::connection($this->getConnection());
        if (!$db->getSchemaBuilder()->hasColumn('booking', 'duplicate_scope')) return;
        if ($db->table('booking')->whereIn('status', ['pending', 'confirmed'])->select('customer_id', 'hotel_id', 'check_in', 'check_out')
            ->groupBy('customer_id', 'hotel_id', 'check_in', 'check_out')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Rollback refused: several active orders share one customer, hotel and stay. Resolve them first.');
        }
        $db->statement("ALTER TABLE booking DROP INDEX uq_booking_active, DROP COLUMN active_duplicate_key, DROP COLUMN duplicate_scope,
            ADD COLUMN active_duplicate_key TINYINT GENERATED ALWAYS AS (CASE WHEN status IN ('pending','confirmed') THEN 1 ELSE NULL END) STORED,
            ADD UNIQUE INDEX uq_booking_active (customer_id,hotel_id,check_in,check_out,active_duplicate_key)");
    }
};
