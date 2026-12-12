<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use OTPHP\TOTP;

class EnrollStaffTotp extends Command
{
    protected $signature = 'rich:enroll-staff-totp {phone} {--replace : Rotate an existing authenticator}';

    protected $description = 'Enroll a staff authenticator from a private console. Optionally bind a trusted staff email.';

    public function handle(): int
    {
        $user = User::where('phone', Phone::normalize($this->argument('phone')))->first();
        if (! $user?->isStaff() || ($user->totp_secret && ! $this->option('replace'))) {
            $this->error('Staff account not found, or already enrolled (use --replace for rotation).');
            return self::FAILURE;
        }
        $email = mb_strtolower(trim((string) $this->ask('Trusted verification email (blank to keep current address)')));
        if ($email !== '' && (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::whereRaw('lower(email) = ?', [$email])->whereKeyNot($user->id)->exists())) {
            $this->error('Invalid or unavailable verification email.');
            return self::FAILURE;
        }
        $totp = TOTP::generate();
        $this->warn('Use a private terminal. Do not share or log this setup key. Add it to an authenticator (TOTP, SHA1, 6 digits, 30 seconds).');
        $this->line($totp->getSecret());
        $step = intdiv(now()->timestamp, 30);
        if (! hash_equals($totp->at($step * 30), trim((string) $this->secret('Current authenticator code')))) {
            $this->error('The code did not match. Nothing changed.');
            return self::FAILURE;
        }
        DB::transaction(function () use ($user, $email, $totp, $step): void {
            $current = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (! $current->isStaff() || $current->security_version !== $user->security_version) {
                throw new \RuntimeException('Staff account changed during enrollment.');
            }
            if ($email !== '') {
                $current->email = $email;
                $current->email_verified_at = null; // first successful email challenge verifies ownership
            }
            $current->forceFill(['totp_secret' => $totp->getSecret(), 'totp_last_step' => $step,
                'security_version' => $current->security_version + 1]);
            $current->setRememberToken(\Illuminate\Support\Str::random(60));
            $current->save();
            ActivityLog::record('auth.totp_enrolled', $current);
        });
        $this->info('Authenticator enrolled. Wait for the next code before signing in.');
        return self::SUCCESS;
    }
}
