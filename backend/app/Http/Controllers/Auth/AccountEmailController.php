<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AccountMail;
use App\Services\EmailCodes;
use App\Services\LoginSecurity;
use App\Services\StaffTotp;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountEmailController extends Controller
{
    public function edit(Request $request)
    {
        $prefix = $this->prefix($request);
        return view('auth.account-email', ['admin' => $prefix === 'admin.email', 'prefix' => $prefix]);
    }

    public function issue(Request $request, EmailCodes $codes, StaffTotp $totp)
    {
        $prefix = $this->prefix($request);
        $user = $request->user();
        $request->session()->forget('new_email');
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'current_password' => ['required', 'string', 'max:200', 'current_password'],
            'totp' => $user->isStaff() ? ['required', 'string', 'size:6'] : ['nullable'],
        ]);
        if ($user->isStaff() && ! $totp->verify($user, $data['totp'])) {
            throw ValidationException::withMessages(['totp' => __('messages.invalid_verification_code')]);
        }
        $email = mb_strtolower(trim($data['email']));
        validator(['email' => $email], ['email' => [Rule::unique('users')->ignore($user->id)]])->validate();
        $codes->issue($request, 'change_email', $email);
        $request->session()->put('new_email', ['id' => $user->id, 'version' => $user->security_version, 'email' => $email]);
        return redirect()->route($prefix . '.edit');
    }

    public function confirm(Request $request, EmailCodes $codes, AccountMail $mail, LoginSecurity $security)
    {
        $prefix = $this->prefix($request);
        $user = $request->user();
        $pending = $request->session()->get('new_email', []);
        abort_unless(($pending['id'] ?? null) === $user->id && $pending['version'] === $user->security_version, 419);
        $codes->verify($request, 'change_email', $pending['email'], $request->validate(['code' => 'required|string|max:100'])['code']);
        $request->session()->forget('new_email');
        try {
            $current = DB::transaction(function () use ($user, $pending, $mail): User {
                $current = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                abort_unless($current->security_version === $pending['version'], 419);
                $oldEmail = $current->email_verified_at ? $current->email : null;
                $current->forceFill(['email' => $pending['email'], 'email_verified_at' => $mail->demo() ? null : now(), 'security_version' => $current->security_version + 1]);
                $current->setRememberToken(Str::random(60));
                $current->save();
                ActivityLog::record('auth.verification_email_changed', $current);
                $mail->notify($oldEmail, 'Rich | Email changed / تغيير البريد', 'Your verification email changed. / تم تغيير بريد التحقق.');
                return $current;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => __('messages.registration_unavailable')]);
        }
        $security->newSession($request, $current);
        return redirect()->route($prefix . '.edit')->with('success', __('messages.email_saved'));
    }

    private function prefix(Request $request): string
    {
        if ($request->user()->isStaff()) {
            abort_unless($request->routeIs('admin.email.*'), 403);
        }
        return $request->routeIs('admin.email.*') ? 'admin.email' : 'profile.email';
    }
}
