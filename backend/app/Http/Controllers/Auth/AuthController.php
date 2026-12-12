<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AccountMail;
use App\Services\EmailCodes;
use App\Services\LoginSecurity;
use App\Support\Phone;
use App\Support\PhoneLogin;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function loginForm()
    {
        return view('auth.login');
    }

    public function login(Request $r, LoginSecurity $security)
    {
        $data = $r->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $user = PhoneLogin::resolve($data['name'], $data['phone'], $data['password']);
        if ($user?->password_change_required_at && \Illuminate\Support\Facades\RateLimiter::attempt('recover:' . $user->id, 1, fn () => true, 300)) {
            $security->sendReview($user, str_repeat('0', 64), true);
        }
        if (! $user || $user->password_change_required_at) {
            ActivityLog::create(['user_id' => null, 'action' => 'auth.login_failed',
                'properties' => ['phone' => mb_substr(Phone::normalize($data['phone']), 0, 30), 'area' => 'storefront'], 'ip_address' => $r->ip()]);
            logger()->warning('Storefront sign-in failed', ['ip' => $r->ip()]);
            return back()->withErrors(['phone' => __('messages.invalid_credentials')])->onlyInput('name', 'phone');
        }
        // Remember-me is not used: an old cookie cannot bypass account security or staff step-up.
        Auth::login($user);
        $security->newSession($r, $user);
        if ($user->isStaff()) {
            ActivityLog::record('auth.login');
        }
        if (config('verification.required')) {
            $security->trackDevice($r, $user);
        }
        return redirect()->intended(route('home'));
    }

    public function registerForm()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $r, EmailCodes $codes, LoginSecurity $security)
    {
        $data = $r->safe()->except('password_confirmation');
        if (! config('verification.required')) {
            Auth::login($user = User::create($data));
            $security->newSession($r, $user);
            return redirect()->route('home');
        }
        $data['password'] = Hash::make($data['password']);
        $r->session()->regenerate();
        $r->session()->forget('registration');
        $codes->issue($r, 'signup', $data['email']);
        $r->session()->put('registration', $data);
        return redirect()->route('register.verify');
    }

    public function verifyForm(Request $r)
    {
        return $r->session()->has('registration') ? view('auth.verify-email', ['action' => route('register.verify.store')]) : redirect()->route('register');
    }

    public function verify(Request $r, EmailCodes $codes, LoginSecurity $security, AccountMail $mail)
    {
        if (! ($data = $r->session()->get('registration'))) {
            return redirect()->route('register');
        }
        $code = $r->validate(['code' => 'required|string|max:100'])['code'];
        $codes->verify($r, 'signup', $data['email'], $code);
        $r->session()->forget('registration');
        try {
            $user = new User;
            $user->forceFill($data + ['email_verified_at' => $mail->demo() ? null : now()])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => __('messages.registration_unavailable')]);
        }
        // Tell the admin accounts a customer registered. The verification code itself goes ONLY to the customer.
        $mail->notifyAdmins('Rich Admin | New customer / عميل جديد',
            "New customer account created / تم إنشاء حساب عميل جديد\nName / الاسم: " . AccountMail::plain($user->name));
        Auth::login($user);
        $security->newSession($r, $user);
        $security->trackDevice($r, $user);
        return redirect()->route('home');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('home');
    }
}
