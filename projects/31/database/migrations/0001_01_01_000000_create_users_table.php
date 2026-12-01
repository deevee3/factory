<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * AdLoop's identity/billing table is app_31_users (the PRD's table name).
     * In the shared iMac Postgres it also sits inside this app's own schema
     * (DB_SCHEMA=app_31), so it never collides with another app.
     *
     * `password` is nullable: sign-in goes through the shared Albert Pass
     * WorkOS application only, so a WorkOS user has no local password.
     * `workos_id` is the Albert Pass user id; `stripe_id` (added by the
     * Cashier migration) is the Stripe customer id.
     */
    public function up(): void
    {
        Schema::create('app_31_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->string('workos_id')->nullable()->unique();
            $table->string('plan')->default('free');
            $table->string('pilot_status')->nullable();
            $table->unsignedInteger('weekly_target')->default(5);
            $table->string('export_format')->default('csv');
            $table->string('timezone')->default('UTC');
            $table->rememberToken();
            $table->timestamps();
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
            $table->string('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app_31_users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
