<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PasswordRules;
use App\Support\Phone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'rich:create-admin {phone : e.g. 01000000000} {--name=Rich Admin : the name used at login} {--email= : e-mail that receives the login codes and alerts}';

    protected $description = 'Create or promote a Rich administrator account (login: name + phone + password)';

    public function handle(): int
    {
        $phone = Phone::normalize($this->argument('phone'));
        if (! preg_match('/^\+?[0-9]{8,15}$/', $phone)) {
            $this->error('Invalid phone number.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Admin password (minimum 12 characters)');
        $check = Validator::make(['password' => $password], ['password' => ['required', 'min:12', PasswordRules::make()]]);
        if ($check->fails()) {
            $this->error($check->errors()->first('password'));

            return self::FAILURE;
        }

        $email = mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('Admin e-mail for login codes and alerts (leave blank to skip)'))));
        $existing = User::firstOrNew(['phone' => $phone]);
        if ($email !== '' && (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::whereRaw('lower(email) = ?', [$email])->when($existing->exists, fn ($q) => $q->whereKeyNot($existing->id))->exists())) {
            $this->error('Invalid or unavailable e-mail.');

            return self::FAILURE;
        }

        $user = $existing;
        if ($email !== '') {
            $user->email = $email;
            $user->email_verified_at = now(); // typed on the server console, so it is trusted
        }
        $user->name = (string) $this->option('name');
        $user->password = Hash::make($password);
        $user->is_admin = true;
        $user->role = 'admin';
        $user->security_version++;
        $user->setRememberToken(\Illuminate\Support\Str::random(60));
        $user->save();

        $this->info('Administrator account created/updated. Log in at /admin/login with this name, phone and password.');

        return self::SUCCESS;
    }
}
