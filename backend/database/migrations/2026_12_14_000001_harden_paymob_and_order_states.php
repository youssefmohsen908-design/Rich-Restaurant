<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const CHECKS = [
        'orders_status_values_chk' => "status IN ('pending','accepted','preparing','ready','completed','rejected','cancelled')",
        'orders_payment_values_chk' => "payment_status IN ('pending_payment','awaiting_review','paid','failed','refunded','rejected')",
        'orders_payment_attempts_chk' => 'payment_attempts >= 0',
    ];

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->text('paymob_client_secret')->nullable()->change();
            $table->timestamp('paymob_intention_reserved_at')->nullable();
            $table->unique('paymob_order_id', 'orders_paymob_order_unique');
        });
        DB::table('orders')->select('id', 'paymob_client_secret')->whereNotNull('paymob_client_secret')->chunkById(100, function ($orders): void {
            foreach ($orders as $order) {
                // Stored plaintext came from the previous application version; query builder bypasses the new cast.
                DB::table('orders')->where('id', $order->id)->update(['paymob_client_secret' => Crypt::encryptString($order->paymob_client_secret)]);
            }
        });
        if (DB::getDriverName() === 'pgsql') {
            foreach (self::CHECKS as $name => $condition) {
                DB::statement("ALTER TABLE orders ADD CONSTRAINT {$name} CHECK ({$condition}) NOT VALID");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach (array_keys(self::CHECKS) as $name) {
                DB::statement("ALTER TABLE orders DROP CONSTRAINT IF EXISTS {$name}");
            }
        }
        // Never put decrypted secrets back in the database; old links may need to be reissued.
        DB::table('orders')->whereNotNull('paymob_client_secret')->update(['paymob_client_secret' => null, 'paymob_intention_at' => null]);
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique('orders_paymob_order_unique');
            $table->dropColumn('paymob_intention_reserved_at');
            $table->string('paymob_client_secret', 255)->nullable()->change();
        });
    }
};
