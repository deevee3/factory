<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Hangover Ledger's identity table, namespaced `hangover_` inside the
     * shared iMac database (schema DB_SCHEMA=hangover_ledger). Sign-in is
     * WorkOS AuthKit only (the shared Albert Pass application), so `password`
     * stays nullable and is never set by the app.
     *
     * `plan` is the access level the PRD defines: free, recovery ($9/mo), or
     * pilot (the $250 Gamblers Anonymous seat). `hourly_value` is the user's
     * own hourly value used when a log leaves it blank.
     */
    public function up(): void
    {
        Schema::create('hangover_users', function (Blueprint $table) {
            $table->id();
            $table->string('workos_user_id')->unique();
            $table->string('email')->unique();
            $table->string('display_name');
            $table->decimal('hourly_value', 8, 2)->nullable();
            $table->string('plan')->default('free');
            $table->string('pilot_org_id')->nullable();
            $table->string('password')->nullable();
            $table->string('remember_token', 100)->nullable();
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
        Schema::dropIfExists('hangover_users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
