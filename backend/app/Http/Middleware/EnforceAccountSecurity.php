<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceAccountSecurity
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('verification.required') && ($user = $request->user())) {
            if ($user->password_change_required_at || $request->session()->get('security.version') !== $user->security_version) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->withErrors(['security' => __('messages.secure_login_required')]);
            }
        }
        return $next($request);
    }
}
