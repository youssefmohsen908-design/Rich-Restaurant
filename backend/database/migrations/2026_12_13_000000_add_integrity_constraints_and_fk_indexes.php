<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data-integrity rules that were only enforced by PHP code until now, plus two foreign keys that had no index.
 *
 * - CHECK constraints (PostgreSQL): money can never be negative and an order line can never have a zero quantity,
 *   even if a bug, a console command or a manual SQL statement tries to write such a row.
 *   They are added NOT VALID: PostgreSQL enforces them for every new or changed row but does not scan the old rows,
 *   so this migration cannot fail on legacy data. Run `ALTER TABLE ... VALIDATE CONSTRAINT ...` later if you want the old rows checked too.
 * - Indexes on activity_logs.user_id and order_status_histories.user_id: PostgreSQL does not index foreign keys by itself,
 *   so deleting a user used to scan both tables completely (ON DELETE SET NULL).
 *
 * Nothing here changes existing data, and the migration can be run twice safely.
 */
return new class extends Migration {
    /** @var array<string, array<string, string>> table => [constraint name => condition] */
    private const CHECKS = [
        'orders' => [
            'orders_total_nonneg_chk' => 'total >= 0',
            'orders_subtotal_nonneg_chk' => 'subtotal >= 0',
            'orders_delivery_fee_nonneg_chk' => 'delivery_fee >= 0',
        ],
        'products' => [
            'products_price_nonneg_chk' => 'price >= 0',
            'products_stock_nonneg_chk' => 'stock_quantity IS NULL OR stock_quantity >= 0',
        ],
        'order_items' => [
            'order_items_quantity_positive_chk' => 'quantity > 0',
            'order_items_unit_price_nonneg_chk' => 'unit_price >= 0',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasIndex('activity_logs', 'activity_logs_user_idx')) {
            Schema::table('activity_logs', fn (Blueprint $t) => $t->index('user_id', 'activity_logs_user_idx'));
        }
        if (! Schema::hasIndex('order_status_histories', 'order_status_histories_user_idx')) {
            Schema::table('order_status_histories', fn (Blueprint $t) => $t->index('user_id', 'order_status_histories_user_idx'));
        }

        if (DB::connection()->getDriverName() !== 'pgsql') {
            return; // SQLite/MySQL: the application-level validation stays the only guard there.
        }

        foreach (self::CHECKS as $table => $constraints) {
            foreach ($constraints as $name => $condition) {
                $exists = DB::selectOne('select 1 as present from pg_constraint where conname = ? and conrelid = ?::regclass', [$name, $table]);
                if ($exists === null) {
                    DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$condition}) NOT VALID");
                }
            }
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (self::CHECKS as $table => $constraints) {
                foreach (array_keys($constraints) as $name) {
                    DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
                }
            }
        }

        if (Schema::hasIndex('order_status_histories', 'order_status_histories_user_idx')) {
            Schema::table('order_status_histories', fn (Blueprint $t) => $t->dropIndex('order_status_histories_user_idx'));
        }
        if (Schema::hasIndex('activity_logs', 'activity_logs_user_idx')) {
            Schema::table('activity_logs', fn (Blueprint $t) => $t->dropIndex('activity_logs_user_idx'));
        }
    }
};
