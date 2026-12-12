<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

class TrustConfiguredProxies extends TrustProxies
{
    public function handle(Request $request, Closure $next)
    {
        // Nginx under Docker supplies trusted HTTPS and visitor IP via FastCGI; only explicit peers elsewhere.
        $this->proxies = array_values(array_filter(array_map('trim', explode(',', (string) config('rich.trusted_proxies'))), static function ($value): bool {
            [$ip, $bits] = array_pad(explode('/', $value, 2), 2, null);
            if (! filter_var($ip, FILTER_VALIDATE_IP)) {
                return false;
            }
            return $bits === null || (ctype_digit($bits) && (int) $bits > 0 && (int) $bits <= (str_contains($ip, ':') ? 128 : 32));
        }));
        $this->headers = Request::HEADER_X_FORWARDED_PROTO;
        if (config('rich.trust_forwarded_for')) {
            $this->headers |= Request::HEADER_X_FORWARDED_FOR;
        }
        $request::setTrustedProxies($this->proxies, $this->headers);
        return $next($request);
    }
}
