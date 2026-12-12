<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PostgresStockConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_two_connections_cannot_buy_the_last_item(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! function_exists('pcntl_fork')) {
            $this->markTestSkipped('Needs PostgreSQL and PHP pcntl.');
        }
        $category = Category::create(['name' => 'Test', 'slug' => 'test', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Last dish', 'price' => 10, 'is_available' => true, 'stock_quantity' => 1]);
        $users = User::factory()->count(2)->create()->modelKeys();
        $dir = sys_get_temp_dir() . '/rich-stock-' . Str::random(16);
        mkdir($dir, 0700);
        DB::disconnect(); // child processes need separate PostgreSQL sessions
        $pids = [];
        try {
            foreach ($users as $i => $id) {
                $pid = pcntl_fork();
                if ($pid < 0) {
                    $this->fail('Could not start worker');
                }
                if ($pid === 0) {
                    $started = microtime(true);
                    touch("$dir/ready-$i");
                    while (! file_exists("$dir/go") && microtime(true) - $started < 5) {
                        usleep(5000);
                    }
                    try {
                        app(OrderService::class)->place(User::findOrFail($id), ['name' => 'Test', 'phone' => '0501111222', 'address' => 'Test address', 'payment_method' => 'cod'], null, [$product->id => ['quantity' => 1]], (string) Str::uuid());
                        exit(0);
                    } catch (ValidationException) {
                        exit(2);
                    } catch (\Throwable $error) {
                        file_put_contents("$dir/error-$i", get_class($error) . ': ' . $error->getMessage());
                        exit(3);
                    }
                }
                $pids[] = $pid;
            }
            $start = microtime(true);
            while ((! file_exists("$dir/ready-0") || ! file_exists("$dir/ready-1")) && microtime(true) - $start < 4) {
                usleep(5000);
            }
            touch("$dir/go");
            $codes = [];
            foreach ($pids as $pid) {
                pcntl_waitpid($pid, $status);
                $codes[] = pcntl_wifexited($status) ? pcntl_wexitstatus($status) : -1;
            }
            sort($codes);
            $this->assertSame([0, 2], $codes);
            $this->assertSame(1, Order::count());
            $this->assertSame(0, $product->fresh()->stock_quantity);
        } finally {
            foreach (glob("$dir/*") ?: [] as $file) {
                unlink($file);
            }
            rmdir($dir);
        }
    }
}
