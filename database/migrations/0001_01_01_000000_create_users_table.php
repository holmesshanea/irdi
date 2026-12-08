<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('email')->unique();
            $table->string('registration_ip', 45)->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamp('email_verified_at')->nullable();

            $table->string('password');

            // Two-factor authentication
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();

            // IRDI membership
            $table->string('membership_status')->default('inactive');
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_super_admin')->default(false);
            $table->boolean('is_moderator')->default(false);
            $table->boolean('is_charter_member')->default(false);
            $table->date('member_since')->nullable();
            $table->timestamp('ethics_agreed_at')->nullable();
            $table->timestamp('best_practices_agreed_at')->nullable();

            $table->boolean('email_member_message_notifications')->default(true);
            $table->string('locale', 5)->default('en');
            $table->timestamp('messaging_disabled_at')->nullable();
            $table->timestamp('messaging_disabled_until')->nullable();

            $table->rememberToken();
            $table->timestamps();

            $table->index('registration_ip');
            $table->index('last_login_ip');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
