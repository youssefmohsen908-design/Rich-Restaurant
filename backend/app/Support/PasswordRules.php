<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/** One password policy for registration, reset and admin password change. */
class PasswordRules
{
    public const MIN = 10;

    public static function make(): Password
    {
        // letters + numbers (not mixed-case, so Arabic-only passwords stay possible).
        return Password::min(self::MIN)->letters()->numbers();
    }
}
