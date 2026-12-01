<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Clear Plate's identity table, namespaced `ft_` so it never collides
     * with another app in the shared iMac database. Sign-in is WorkOS AuthKit
     * (the shared Albert Pass application) only, so `password` stays nullable
     * and is never set. `plan_status` is the PRD's plan column: 'free' until a
     * Stripe subscription is active, then 'paid'.
     */
    public function up(): void
    {
        Schema::create('ft_users', function (Blueprint $table) {
            $table->id();
            $table->string('workos_user_id')->unique();
            $table->string('email')->unique();
            $table->string('display_name');
            $table->string('plan_status')->default('free');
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
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('ft_users');
    }
};
