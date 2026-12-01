<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The identity table is namespaced tpf_ because Third Place Commons shares
     * the iMac Postgres with the other factory apps (PRD: "Database: Shared
     * iMac Postgres, namespaced tables").
     *
     * `password` is nullable and never set: sign-in goes through WorkOS AuthKit
     * only. `workos_user_id` links the local record to the shared Albert Pass
     * WorkOS user.
     */
    public function up(): void
    {
        Schema::create('tpf_users', function (Blueprint $table) {
            $table->id();
            $table->string('workos_user_id')->unique();
            $table->string('email')->unique();
            $table->string('display_name');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->string('role')->default('member');
            $table->string('neighborhood')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        // Laravel plumbing tables keep their framework names: sessions, cache,
        // and jobs are not app data.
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
        Schema::dropIfExists('tpf_users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
