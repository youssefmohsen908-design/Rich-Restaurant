<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginReviewController extends Controller
{
    public function show(string $token)
    {
        $review = $this->review($token);
        $user = User::findOrFail($review->user_id);
        abort_unless($review->security_version === $user->security_version, 410);
        return response()->view('auth.login-review', ['token' => $token, 'locked' => $review->reviewed_at !== null])
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function decide(Request $request, string $token)
    {
        $decision = $request->validate(['decision' => 'required|in:yes,no'])['decision'];
        $userId = DB::transaction(function () use ($token, $decision): int {
            $review = $this->review($token, true);
            $user = User::whereKey($review->user_id)->lockForUpdate()->firstOrFail();
            abort_unless($review->reviewed_at === null && $review->security_version === $user->security_version, 410);
            $reviews = DB::table('login_reviews')->where('hash', $review->hash);
            if ($decision === 'yes') {
                $reviews->delete();
                return $user->id;
            }
            $user->forceFill(['password_change_required_at' => now(), 'security_version' => $user->security_version + 1]);
            $user->setRememberToken(Str::random(60));
            $user->save();
            DB::table('security_devices')->where('user_id', $user->id)->delete();
            $reviews->update(['reviewed_at' => now(), 'security_version' => $user->security_version]);
            logger()->warning('New sign-in reported unrecognized', ['user_id' => $user->id]);
            return $user->id;
        });
        if ($decision === 'no') {
            if (Auth::id() === $userId) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            return redirect()->route('security.review', $token);
        }
        return redirect()->route('home')->with('success', __('messages.login_review_confirmed'));
    }

    public function reset(Request $request, string $token)
    {
        $password = $request->validate(['password' => ['required', 'confirmed', PasswordRules::make()]])['password'];
        $userId = DB::transaction(function () use ($token, $password): int {
            $review = $this->review($token, true);
            $user = User::whereKey($review->user_id)->lockForUpdate()->firstOrFail();
            abort_unless($review->reviewed_at !== null && $user->password_change_required_at && $review->security_version === $user->security_version, 410);
            if (Hash::check($password, $user->password)) {
                throw ValidationException::withMessages(['password' => __('messages.use_different_password')]);
            }
            $user->forceFill(['password' => $password, 'password_change_required_at' => null, 'security_version' => $user->security_version + 1]);
            $user->setRememberToken(Str::random(60));
            $user->save();
            DB::table('login_reviews')->where('hash', $review->hash)->delete();
            return $user->id;
        });
        if (Auth::id() === $userId) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        return redirect()->route('login')->with('success', __('messages.password_secured'));
    }

    private function review(string $token, bool $lock = false): object
    {
        $query = DB::table('login_reviews')->where('hash', hash('sha256', $token))->where('expires_at', '>', now());
        $review = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($review, 410);
        return $review;
    }
}
