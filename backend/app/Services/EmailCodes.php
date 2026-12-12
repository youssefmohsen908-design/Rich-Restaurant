<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

class EmailCodes
{
    public function __construct(private AccountMail $mail) {}

    public function issue(Request $request, string $purpose, ?string $email): void
    {
        $request->session()->forget('email_code.' . $purpose);
        $code = (string) random_int(100000, 999999);
        $demo = $this->mail->demo();
        // Local demo (no mail key, local env, localhost only): no e-mail is sent and any code is accepted.
        // It switches itself off as soon as RESEND_API_KEY / BREVO_API_KEY is set.
        if (! $demo) {
            abort_unless($this->mail->configured() && $email, 503, __('messages.verification_unavailable'));
            // Whoever types an address in the form could otherwise flood that inbox from many IPs: cap codes per address.
            abort_unless(RateLimiter::attempt('otp-address:' . hash('sha256', mb_strtolower((string) $email)), 5, fn () => true, 600), 429);
            try {
                $this->mail->send($email, 'Rich | Verification / التحقق', "Verification code / رمز التحقق: {$code}\nValid for 10 minutes / صالح لمدة عشر دقائق.");
            } catch (Throwable $error) {
                report($error);
                abort(503, __('messages.verification_unavailable'));
            }
        }
        $request->session()->put('email_code.' . $purpose, [
            'digest' => $this->digest($code), 'until' => now()->addMinutes(10)->timestamp,
            'email' => $email, 'demo' => $demo, 'remaining' => 5,
        ]);
    }

    public function verify(Request $request, string $purpose, ?string $email, string $code): void
    {
        $key = 'email_code.' . $purpose;
        $state = $request->session()->get($key);
        if ($state && $state['remaining'] > 0 && $state['until'] > now()->timestamp && $state['email'] === $email) {
            $state['remaining']--;
            $request->session()->put($key, $state);
            if (($state['demo'] && $this->mail->demo()) || (! $state['demo'] && $this->mail->configured() && hash_equals($state['digest'], $this->digest($code)))) {
                $request->session()->forget($key);
                return;
            }
        }
        throw ValidationException::withMessages(['code' => __('messages.invalid_verification_code')]);
    }

    private function digest(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
