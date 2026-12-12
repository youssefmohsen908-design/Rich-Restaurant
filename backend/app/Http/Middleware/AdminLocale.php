<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin panel follows the same language choice as the storefront (session locale, set by SetLocale).
 * Nothing is forced here any more, so the English / Arabic switch works in the admin too.
 */
class AdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}
