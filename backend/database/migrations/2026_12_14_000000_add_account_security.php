<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('totp_secret')->nullable();
            $table->unsignedBigInteger('totp_last_step')->nullable();
            $table->timestamp('password_change_required_at')->nullable();
            $table->unsignedInteger('security_version')->default(0);
        });
        // The old migration marked legacy emails verified without proof. Require fresh possession for all existing users.
        DB::table('users')->whereNotNull('email_verified_at')->update(['email_verified_at' => null]);
        Schema::create('security_devices', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('hash', 64);
            $table->timestamp('last_seen_at');
            $table->primary(['user_id', 'hash']);
            $table->index('last_seen_at');
        });
        Schema::create('login_reviews', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('hash', 64)->primary();
            $table->string('device_hash', 64);
            $table->timestamp('expires_at')->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedInteger('security_version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_reviews');
        Schema::dropIfExists('security_devices');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['totp_secret', 'totp_last_step', 'password_change_required_at', 'security_version']));
    }
};
