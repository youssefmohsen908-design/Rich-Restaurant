<?php

namespace App\Services;

use App\Jobs\SendAccountMail;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class AccountMail
{
    public function configured(): bool
    {
        return match (config('verification.provider')) {
            'resend' => filled(config('verification.resend_key')),
            'brevo' => filled(config('verification.brevo_key')),
            default => false,
        } && filter_var(config('verification.from_address'), FILTER_VALIDATE_EMAIL) !== false;
    }

    public function demo(): bool
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        return app()->environment('local') && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true) && config('verification.demo')
            && blank(config('verification.resend_key')) && blank(config('verification.brevo_key'));
    }

    public function send(string $email, string $subject, string $text, ?string $idempotency = null): void
    {
        if (! $this->configured()) {
            throw new RuntimeException('Account email is not configured.');
        }

        $from = config('verification.from_address');
        $request = Http::asJson()->acceptJson()->timeout(8)->connectTimeout(3)->withoutRedirecting();
        try {
            $result = match (config('verification.provider')) {
                'resend' => $request->withToken(config('verification.resend_key'))
                    ->withHeaders($idempotency ? ['Idempotency-Key' => $idempotency] : [])->post('https://api.resend.com/emails', [
                    'from' => $from, 'to' => [$email], 'subject' => $subject, 'text' => $text,
                ]),
                'brevo' => $request->withHeaders(['api-key' => config('verification.brevo_key')])->post('https://api.brevo.com/v3/smtp/email', [
                    'sender' => ['email' => $from], 'to' => [['email' => $email]], 'subject' => $subject, 'textContent' => $text,
                    'htmlContent' => '<p>' . nl2br(e($text)) . '</p>',
                    ...($idempotency ? ['headers' => ['IdempotencyKey' => $idempotency]] : []),
                ]),
            };
        } catch (Throwable) {
            throw new RuntimeException('Account email transport failed.');
        }
        if (config('verification.provider') === 'brevo' && $idempotency && $result->json('code') === 'duplicate_parameter'
            && str_contains(strtolower((string) $result->json('message')), 'idempotency')) {
            return;
        }
        if (! $result->successful()) {
            throw new RuntimeException('Account email rejected, HTTP ' . $result->status());
        }
    }

    public function notify(?string $email, string $subject, string $text): void
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $this->configured()) {
            return;
        }
        // Mail failures must not roll back a successful payment or login.
        try {
            SendAccountMail::dispatch($email, $subject, $text)->afterCommit();
        } catch (Throwable $error) {
            report($error);
        }
    }

    /**
     * Verified e-mail addresses of the admin accounts, plus RICH_ADMIN_ALERT_EMAIL.
     * Empty until a mail provider key is configured, so nothing is ever sent before then.
     *
     * @return list<string>
     */
    public function adminRecipients(): array
    {
        if (! $this->configured()) {
            return [];
        }
        $emails = [];
        try {
            $emails = User::query()
                ->where(fn ($q) => $q->where('is_admin', true)->orWhere('role', 'admin'))
                ->whereNotNull('email')->whereNotNull('email_verified_at')
                ->orderBy('id')->limit(20)->pluck('email')->all();
        } catch (Throwable $error) {
            report($error);
        }
        $emails[] = config('verification.admin_alert_email');

        $unique = [];
        foreach ($emails as $email) {
            if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                $unique[mb_strtolower($email)] = $email;
            }
        }

        return array_values($unique);
    }

    /** Sends an alert to every admin address. Never throws: an alert must not break a payment, a delivery or a sign-up. */
    public function notifyAdmins(string $subject, string $text): void
    {
        foreach ($this->adminRecipients() as $email) {
            $this->notify($email, $subject, $text);
        }
    }

    /** Collapses whitespace/newlines and trims a customer-supplied value so it cannot inject fake lines into an e-mail. */
    public static function plain(?string $value, int $max = 80): string
    {
        return mb_substr(trim((string) preg_replace('/[\\x00-\\x1F\\x7F\\s]+/u', ' ', (string) $value)), 0, $max);
    }
}
