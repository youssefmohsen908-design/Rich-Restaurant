<?php

namespace App\Services;

use App\Models\User;
use OTPHP\TOTP;

class StaffTotp
{
    public function verify(User $user, string $code): bool
    {
        if (! $user->totp_secret || ! preg_match('/^\d{6}$/D', $code)) {
            return false;
        }
        $totp = TOTP::createFromSecret($user->totp_secret);
        $step = intdiv(now()->timestamp, 30);
        foreach ([$step, $step - 1, $step + 1] as $candidate) {
            if (hash_equals($totp->at($candidate * 30), $code)) {
                return User::whereKey($user->id)->where('security_version', $user->security_version)
                    ->where(fn ($query) => $query->whereNull('totp_last_step')->orWhere('totp_last_step', '<', $candidate))
                    ->update(['totp_last_step' => $candidate]) === 1;
            }
        }
        return false;
    }
}
