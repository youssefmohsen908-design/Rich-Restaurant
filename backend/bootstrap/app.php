<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        // Paymob server-to-server callback: deliberately outside the "web" group (no session, no CSRF cookie,
        // no per-IP limit). It is protected by the HMAC signature check instead.
        then: function (): void {
            Illuminate\Support\Facades\Route::post('/webhooks/paymob', App\Http\Controllers\PaymobWebhookController::class)->name('paymob.webhook');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(Illuminate\Http\Middleware\TrustProxies::class, App\Http\Middleware\TrustConfiguredProxies::class);

        $middleware->alias([
            'admin' => App\Http\Middleware\EnsureAdmin::class,
            'admin.ip' => App\Http\Middleware\RestrictAdminIp::class,
            'permission' => App\Http\Middleware\RequirePermission::class,
            'admin.locale' => App\Http\Middleware\AdminLocale::class,
            'human' => App\Http\Middleware\HumanCheck::class,
            'auth.session' => Illuminate\Session\Middleware\AuthenticateSession::class,
        ]);

        // Signed-out visitors of /admin go to the admin login, everyone else to the storefront login.
        $middleware->redirectGuestsTo(fn ($request) => $request->is('admin', 'admin/*') ? route('admin.login') : route('login'));

        $middleware->web(append: [SetLocale::class, SecurityHeaders::class, 'throttle:global', App\Http\Middleware\EnforceAccountSecurity::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'code', 'totp']);
    })
    ->create();

// Repository layout: the single .env lives in the repository root (next to docker-compose.yml). In Docker the variables come from
// the environment and this file does not exist, so nothing changes there.
if (is_file(dirname(__DIR__, 2) . '/.env') && ! is_file(dirname(__DIR__) . '/.env')) {
    $app->useEnvironmentPath(dirname(__DIR__, 2));
}

return $app;
