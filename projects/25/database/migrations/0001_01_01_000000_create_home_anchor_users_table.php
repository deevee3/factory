<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Hearthline's identity table, namespaced `home_anchor_` so it never
     * collides with another app in the shared database. Sign-in is WorkOS
     * AuthKit only (the shared Albert Pass application), so `password` stays
     * nullable and is never set by the app.
     *
     * `org_id` has no foreign key: the org table is created by a later
     * migration, and a user is attached to an org at sign-in (or through an
     * invite). `role` is the app role from the PRD: admin, staff, or client.
     */
    public function up(): void
    {
        Schema::create('home_anchor_users', function (Blueprint $table) {
            $table->id();
            $table->string('workos_user_id')->unique();
            $table->unsignedBigInteger('org_id')->nullable();
            $table->string('role')->default('staff');
            $table->string('name');
            $table->string('email')->unique();
            $table->boolean('notification_preferences')->default(true);
            $table->string('password')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();

            $table->index('org_id');
            $table->index('role');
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
        Schema::dropIfExists('home_anchor_users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
