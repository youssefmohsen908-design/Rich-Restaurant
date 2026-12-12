<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('rich:about', function () { $this->info('Rich'); })->purpose('Show Rich application information');

// Housekeeping so tables never grow without limit. Needs one scheduler process:
// `php artisan schedule:work` (Docker "scheduler" service) or a cron line `* * * * * php artisan schedule:run`.
Schedule::command('model:prune')->dailyAt('03:30')->onOneServer();
Schedule::command('auth:clear-resets')->hourly()->onOneServer();
Schedule::call(function (): void {
    \Illuminate\Support\Facades\DB::table('login_reviews')->where('expires_at', '<', now())->delete();
    \Illuminate\Support\Facades\DB::table('security_devices')->where('last_seen_at', '<', now()->subDays(180))->delete();
})->name('prune-account-security')->daily()->onOneServer();
Schedule::command('queue:prune-failed --hours=720')->daily()->onOneServer();

// Card orders nobody paid for are cancelled and their stock returned (PAYMOB_UNPAID_EXPIRY_MINUTES, default 60).
Schedule::call(fn () => app(App\Services\OrderService::class)->cancelUnpaidCardOrders())->name('cancel-unpaid-card-orders')->everyFiveMinutes()->onOneServer();
