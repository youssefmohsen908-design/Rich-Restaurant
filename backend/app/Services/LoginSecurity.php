<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoginSecurity
{
    public function __construct(private AccountMail $mail) {}

    public function newSession(Request $request, User $user): void
    {
        $request->session()->regenerate();
        $request->session()->put('security.version', $user->security_version);
    }

    public function trackDevice(Request $request, User $user): void
    {
        $cookie = $request->cookie('rich_device');
        $token = is_string($cookie) && preg_match('/^[a-zA-Z0-9]{64}$/D', $cookie) ? $cookie : Str::random(64);
        Cookie::queue('rich_device', $token, 60 * 24 * 180, '/', null, config('session.secure'), true, false, 'lax');
        $hash = hash('sha256', $token . '|' . substr((string) $request->userAgent(), 0, 512));
        $inserted = DB::table('security_devices')->insertOrIgnore(['user_id' => $user->id, 'hash' => $hash, 'last_seen_at' => now()]);
        if ($inserted === 0) {
            DB::table('security_devices')->where(['user_id' => $user->id, 'hash' => $hash])->update(['last_seen_at' => now()]);
            return;
        }
        if (! $user->email_verified_at || ! $user->email || ! $this->mail->configured()) {
            return;
        }
        $this->sendReview($user, $hash);
    }

    public function sendReview(User $user, string $hash, bool $locked = false): void
    {
        if (! $user->email_verified_at || ! $user->email || ! $this->mail->configured()) {
            return;
        }
        $review = Str::random(64);
        DB::table('login_reviews')->insert([
            'hash' => hash('sha256', $review), 'user_id' => $user->id, 'device_hash' => $hash,
            'expires_at' => now()->addHours(24), 'security_version' => $user->security_version, 'reviewed_at' => $locked ? now() : null,
        ]);
        // Build this sensitive URL from the configured origin, never the request Host header.
        $link = rtrim(config('app.url'), '/') . route('security.review', $review, false);
        $this->mail->notify($user->email, 'Rich | New sign-in / تسجيل دخول جديد', "Review your account security. Was this sign-in you?\nتم تسجيل الدخول من متصفح أو جهاز جديد. هل كنت أنت؟\n{$link}");
    }

    public function adminAttempt(Request $request, ?User $user, string $result, bool $send = true): void
    {
        logger()->log($result === 'success' ? 'notice' : 'warning', 'Staff sign-in ' . $result, ['staff_id' => $user?->id, 'ip' => $request->ip()]);
        if (! $send) {
            return;
        }
        $email = $user?->isStaff() && $user->email_verified_at ? $user->email : null;
        $email = $email ?: config('verification.admin_alert_email');
        $this->mail->notify($email, 'Rich Admin | Sign-in / دخول لوحة الإدارة', 'Admin sign-in / محاولة دخول الإدارة: ' . $result . "\nIP: " . $request->ip());
    }
}
