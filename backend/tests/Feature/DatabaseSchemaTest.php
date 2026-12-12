<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Migrations: they run in file-name order, produce the schema the code expects, and the database itself guards the money columns. */
class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_migration_ran_in_file_name_order_and_none_is_duplicated(): void
    {
        $files = collect(glob(database_path('migrations/*.php')))->map(fn ($f) => basename($f, '.php'))->sort()->values();

        $this->assertGreaterThan(15, $files->count());
        $this->assertSame($files->all(), $files->unique()->all(), 'two migration files share the same name');
        $this->assertSame($files->all(), DB::table('migrations')->orderBy('id')->pluck('migration')->all(), 'migrations must run exactly in file-name order');
    }

    public function test_the_schema_has_what_the_application_code_expects(): void
    {
        $expected = [
            'users' => ['name', 'phone', 'address', 'country', 'role', 'is_admin', 'password'],
            'categories' => ['name', 'name_en', 'slug', 'description_en', 'sort_order', 'is_active'],
            'products' => ['category_id', 'name', 'name_en', 'price', 'image_path', 'is_available', 'is_featured', 'stock_quantity'],
            'orders' => ['user_id', 'order_number', 'subtotal', 'delivery_fee', 'total', 'status', 'payment_status', 'idempotency_key', 'stock_restored', 'paymob_order_id', 'paymob_client_secret', 'paymob_transaction_id', 'payment_attempts'],
            'order_items' => ['order_id', 'product_id', 'product_name', 'product_name_en', 'unit_price', 'quantity'],
            'order_status_histories' => ['order_id', 'type', 'from_value', 'to_value', 'user_id'],
            'activity_logs' => ['user_id', 'action', 'subject_type', 'subject_id', 'properties', 'ip_address'],
            'complaints' => ['user_id', 'customer_name', 'phone', 'subject', 'message', 'status', 'admin_reply', 'replied_by'],
            'payment_methods' => ['code', 'is_enabled', 'account_number', 'sort_order'],
            'banners' => ['title', 'title_en', 'image_path', 'link_url', 'is_active'],
            'sessions' => ['id', 'user_id', 'payload', 'last_activity'],
            'cache' => ['key', 'value', 'expiration'],
            'jobs' => ['queue', 'payload', 'attempts'],
            'failed_jobs' => ['uuid', 'payload', 'exception'],
        ];

        foreach ($expected as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "table {$table} is missing");
            $this->assertTrue(Schema::hasColumns($table, $columns), "table {$table} lacks one of: " . implode(', ', $columns));
        }

        // Two-factor login was removed: its columns must be gone after the whole chain of migrations.
        foreach (['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_last_step'] as $column) {
            $this->assertFalse(Schema::hasColumn('users', $column), "users.{$column} should have been dropped");
        }
    }

    public function test_unique_keys_and_foreign_key_indexes_exist(): void
    {
        foreach ([['users', ['phone']], ['orders', ['order_number']], ['orders', ['idempotency_key']], ['orders', ['paymob_transaction_id']], ['categories', ['slug']], ['payment_methods', ['code']]] as [$table, $columns]) {
            $this->assertTrue(Schema::hasIndex($table, $columns, 'unique'), "{$table}(" . implode(',', $columns) . ') must be unique');
        }

        foreach ([['orders', 'orders_user_idx'], ['order_items', 'order_items_order_idx'], ['order_items', 'order_items_product_idx'], ['products', 'products_category_idx'],
            ['activity_logs', 'activity_logs_user_idx'], ['order_status_histories', 'order_status_histories_user_idx'], ['complaints', 'complaints_replied_by_idx']] as [$table, $index]) {
            $this->assertTrue(Schema::hasIndex($table, $index), "index {$index} on {$table} is missing");
        }
    }

    public function test_the_database_rejects_negative_money_and_empty_order_lines(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('CHECK constraints are added on PostgreSQL only.');
        }

        $category = Category::create(['name' => 'Meals', 'slug' => 'meals']);
        $order = Order::create(['order_number' => 'RCH-TEST-000001', 'customer_name' => 'C', 'phone' => '01000000000', 'address' => 'A', 'payment_method' => 'cod', 'total' => 10]);

        $this->assertRejected(fn () => Product::create(['category_id' => $category->id, 'name' => 'Free money', 'price' => -1]));
        $this->assertRejected(fn () => Product::create(['category_id' => $category->id, 'name' => 'Minus stock', 'price' => 5, 'stock_quantity' => -1]));
        $this->assertRejected(fn () => Order::create(['order_number' => 'RCH-TEST-000002', 'customer_name' => 'C', 'phone' => '01000000000', 'address' => 'A', 'payment_method' => 'cod', 'total' => -5]));
        $this->assertRejected(fn () => $order->items()->create(['product_name' => 'Zero', 'unit_price' => 5, 'quantity' => 0]));
        $this->assertRejected(fn () => $order->items()->create(['product_name' => 'Negative price', 'unit_price' => -5, 'quantity' => 1]));

        // Normal rows are still accepted (unlimited stock = NULL stays valid).
        Product::create(['category_id' => $category->id, 'name' => 'Fine', 'price' => 5, 'stock_quantity' => null]);
        $order->items()->create(['product_name' => 'Fine', 'unit_price' => 5, 'quantity' => 2]);
        $this->assertSame(1, Product::count());
        $this->assertSame(1, $order->items()->count());
    }

    /** Runs the write in its own savepoint so the surrounding test transaction stays usable after the expected failure. */
    private function assertRejected(callable $write): void
    {
        try {
            DB::transaction($write);
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The database accepted a row that must be rejected.');
    }
}
