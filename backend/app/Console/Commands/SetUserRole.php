<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Console\Command;

class SetUserRole extends Command
{
    protected $signature = 'rich:set-role {phone} {role : customer|staff|manager|admin}';

    protected $description = 'Change the role of an existing account (staff, manager, admin or customer)';

    public function handle(): int
    {
        $role = $this->argument('role');
        if (! array_key_exists($role, config('rich.roles'))) {
            $this->error('Unknown role. Use: ' . implode(', ', array_keys(config('rich.roles'))));

            return self::FAILURE;
        }

        $user = User::where('phone', Phone::normalize($this->argument('phone')))->first();
        if (! $user) {
            $this->error('No account with that phone number.');

            return self::FAILURE;
        }

        $user->forceFill(['role' => $role, 'is_admin' => $role === 'admin', 'security_version' => $user->security_version + 1, 'remember_token' => \Illuminate\Support\Str::random(60)])->save();
        if ($role === 'customer') {
            $user->forceFill(['totp_secret' => null, 'totp_last_step' => null])->save();
        }
        ActivityLog::record('user.role_changed', $user, ['role' => $role]);
        $this->info("Role of {$user->name} ({$user->phone}) is now {$role}.");

        return self::SUCCESS;
    }
}
