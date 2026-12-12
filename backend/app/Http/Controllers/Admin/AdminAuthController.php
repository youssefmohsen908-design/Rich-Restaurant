<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AccountMail;
use App\Services\EmailCodes;
use App\Services\LoginSecurity;
use Illuminate\Validation\ValidationException;
use App\Support\Phone;
use App\Support\PhoneLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->user()?->isStaff() && (! config('verification.required') || $request->session()->get('staff.verified_id') === $request->user()->id)) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request, EmailCodes $codes, LoginSecurity $security): RedirectResponse
    {
        $request->session()->forget(['staff.pending', 'email_code.staff']);
        $target = is_string($request->input('phone')) ? User::where('phone', Phone::normalize($request->input('phone')))->first() : null;
        try {
            $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:200'],
            ]);
        } catch (ValidationException $error) {
            $security->adminAttempt($request, $target, 'invalid_form');
            throw $error;
        }

        // Same message for a wrong name / phone / password and for a customer account, so the form
        // never reveals which accounts exist or which of them are customers.
        $fail = fn () => back()->withErrors(['phone' => __('الاسم أو رقم الهاتف أو كلمة المرور غير صحيحة.')])->onlyInput('name', 'phone');

        $user = PhoneLogin::resolve($data['name'], $data['phone'], $data['password']);

        if (! $user) {
            // Audit trail for failed staff logins: the attempted phone is logged, never the password.
            ActivityLog::create(['user_id' => null, 'action' => 'auth.login_failed',
                'properties' => ['phone' => mb_substr(Phone::normalize($data['phone']), 0, 30), 'area' => 'admin'], 'ip_address' => $request->ip()]);

            $security->adminAttempt($request, $target, 'password_failed');
            return $fail();
        }

        if (! $user->isStaff() || $user->password_change_required_at) {
            $security->adminAttempt($request, $user, 'credentials_rejected');
            return $fail();
        }
        if (! config('verification.required')) {
            Auth::login($user);
            $security->newSession($request, $user);
            ActivityLog::record('auth.login');
            return redirect()->intended(route('admin.dashboard'));
        }
        $security->adminAttempt($request, $user, 'email_challenge_started', false);
        $security->newSession($request, $user);
        try {
            $codes->issue($request, 'staff', $user->email);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error) {
            $security->adminAttempt($request, $user, 'email_unavailable');
            throw $error;
        }
        $request->session()->put('staff.pending', ['id' => $user->id, 'version' => $user->security_version]);
        return redirect()->route('admin.verify');
    }

    public function verifyForm(Request $request)
    {
        return $request->session()->has('staff.pending') ? response()->view('admin.verify')->header('Cache-Control', 'no-store') : redirect()->route('admin.login');
    }

    public function verify(Request $request, EmailCodes $codes, LoginSecurity $security, AccountMail $mail): RedirectResponse
    {
        $pending = $request->session()->get('staff.pending', []);
        $user = isset($pending['id']) ? User::find($pending['id']) : null;
        if (! $user?->isStaff() || $user->password_change_required_at || $user->security_version !== $pending['version']) {
            $request->session()->forget('staff.pending');
            return redirect()->route('admin.login');
        }
        try {
            $code = $request->validate(['code' => 'required|string|max:100'])['code'];
            $codes->verify($request, 'staff', $user->email, $code);
        } catch (ValidationException $error) {
            $security->adminAttempt($request, $user, 'email_code_failed');
            throw $error;
        }
        if (! $mail->demo() && ! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        $request->session()->forget('staff.pending');
        Auth::login($user);
        $security->newSession($request, $user);
        $request->session()->put('staff.verified_id', $user->id);
        ActivityLog::record('auth.login');
        $security->adminAttempt($request, $user, 'success');
        $security->trackDevice($request, $user);
        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        ActivityLog::record('auth.logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', __('تم تسجيل الخروج بنجاح.'));
    }
}
