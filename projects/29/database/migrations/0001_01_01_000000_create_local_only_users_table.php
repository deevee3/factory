<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * OnlyHere Cincinnati's identity table, namespaced `local_only_` so it
     * never collides with another app in the shared database. Sign-in is
     * WorkOS AuthKit only (the shared Albert Pass application), so there is
     * no local password login: `password` stays nullable and is never set.
     * `role` is the app role from the PRD: 'free' until a Stripe featured
     * listing subscription is active, then 'business'.
     */
    public function up(): void
    {
        Schema::create('local_only_users', function (Blueprint $table) {
            $table->id();
            $table->string('workos_id')->unique();
            $table->string('email')->unique();
            $table->string('name');
            $table->string('role')->default('free');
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
        Schema::dropIfExists('local_only_users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
