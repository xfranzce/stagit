<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Two-factor sign-in, passkeys and brute-force lock-outs for the admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();          // encrypted
            $table->text('two_factor_recovery_codes')->nullable();  // encrypted list of hashes
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('two_factor_last_step')->nullable(); // a code works once
        });

        Schema::create('admin_passkeys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_user_id')->constrained('admin_users')->cascadeOnDelete();
            $table->string('name', 80);
            $table->text('credential_id');                 // base64url
            $table->char('credential_hash', 64)->unique(); // sha256 of credential_id, for lookups
            $table->text('public_key');
            $table->unsignedBigInteger('sign_count')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('login_lockouts', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 64)->unique(); // an IPv4 address, or an IPv6 /64 network
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedInteger('level')->default(0); // lock-outs so far; each one doubles the next
            $table->string('last_email', 150)->nullable();
            $table->timestamp('window_started_at')->nullable();
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_lockouts');
        Schema::dropIfExists('admin_passkeys');
        Schema::table('admin_users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_last_step']);
        });
    }
};
