<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * HoldKeeper's identity table, namespaced `hold_agent_` so it never
     * collides with another app in the shared database. There is no local
     * password login: sign-in is WorkOS AuthKit through the shared Albert
     * Pass application, so `password` stays nullable and is never set.
     *
     * `role` is the app role from the PRD: `user`, `agent`, `admin`.
     * `plan_status` mirrors the Stripe plan (`none`, `pay_per_call`,
     * `monthly`, `cancelled`). `credits` is the number of completed calls
     * the user can still book — the monthly plan grants 3, a $5 pay-per-call
     * payment grants 1.
     */
    public function up(): void
    {
        Schema::create('hold_agent_users', function (Blueprint $table) {
            $table->id();
            $table->string('workos_id')->unique();
            $table->string('email')->unique();
            $table->string('name');
            $table->string('role')->default('user');
            $table->string('plan_status')->default('none');
            $table->integer('credits')->default(0);
            $table->json('notification_preferences')->default('{}');
            $table->string('password')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamp('email_verified_at')->nullable();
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
        Schema::dropIfExists('hold_agent_users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
