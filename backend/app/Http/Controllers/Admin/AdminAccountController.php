<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\PasswordRules;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function edit(): View
    {
        return view('admin.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordRules::make()],
        ], [
            'current_password.current_password' => __('كلمة المرور الحالية غير صحيحة.'),
            'password.confirmed' => __('تأكيد كلمة المرور غير مطابق.'),
            'password.different' => __('كلمة المرور الجديدة يجب أن تختلف عن الحالية.'),
            'password.min' => __('كلمة المرور يجب ألا تقل عن 10 أحرف.'),
            'password.letters' => __('كلمة المرور يجب أن تحتوي على حروف.'),
            'password.numbers' => __('كلمة المرور يجب أن تحتوي على أرقام.'),
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $data['password'], 'security_version' => $user->security_version + 1])->save();
        $request->session()->put('security.version', $user->security_version); // hashed by the model cast
        Auth::logoutOtherDevices($data['password']); // ends every other session of this account
        $request->session()->regenerate();
        ActivityLog::record('auth.password_changed');

        return back()->with('success', __('تم تغيير كلمة المرور بنجاح.'));
    }
}
