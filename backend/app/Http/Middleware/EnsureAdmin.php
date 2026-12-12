<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lets any staff-level account (staff, manager, admin) into the admin area. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) $request->user()?->isStaff(), 403);

        if (config('verification.required') && $request->session()->get('staff.verified_id') !== $request->user()->id) {
            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
