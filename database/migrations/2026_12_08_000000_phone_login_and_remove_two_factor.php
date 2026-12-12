<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Login is now name + phone + password (no email, no email verification, no two-factor).
 * - phone numbers are normalised and made unique,
 * - email becomes optional (kept only for old accounts),
 * - the two-factor columns are dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Normalise existing phone numbers and make sure no two accounts share one.
        // The rule is copied here on purpose: a migration must keep working even if App\Support\Phone changes later.
        $normalize = static function (?string $value): string {
            $value = strtr((string) $value, [
                '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
                '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            ]);
            $plus = str_starts_with(trim($value), '+') ? '+' : '';

            return $plus . preg_replace('/\D+/', '', $value);
        };
        $seen = [];
        $dupes = [];
        foreach (DB::table('users')->select('id', 'phone')->orderBy('id')->get() as $row) {
            $normalized = $normalize($row->phone);
            if ($normalized === '' || ! preg_match('/^\+?[0-9]{8,15}$/', $normalized)) {
                DB::table('users')->where('id', $row->id)->update(['phone' => null]); // cannot log in until staff set a phone
                continue;
            }
            if (isset($seen[$normalized])) {
                $dupes[] = "{$normalized} (users #{$seen[$normalized]} and #{$row->id})";
                continue;
            }
            $seen[$normalized] = $row->id;
            DB::table('users')->where('id', $row->id)->update(['phone' => $normalized]);
        }
        if ($dupes !== []) {
            throw new RuntimeException('Two accounts share the same phone number; fix them, then run the migration again: ' . implode(', ', $dupes));
        }

        // 2) Schema changes.
        Schema::table('users', function (Blueprint $t) {
            $t->string('email')->nullable()->change();
            $t->unique('phone', 'users_phone_unique');
        });

        foreach (['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_last_step'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                Schema::table('users', fn (Blueprint $t) => $t->dropColumn($column));
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique('users_phone_unique');
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery_codes')->nullable();
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->unsignedBigInteger('two_factor_last_step')->nullable();
        });
    }
};
