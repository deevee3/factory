<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Handmark's user table, namespaced per the PRD as human_artifacts_users
     * so apps sharing the iMac Postgres never collide. `password` is
     * nullable: sign-in goes through the shared Albert Pass WorkOS
     * application only, so a WorkOS user has no local password.
     * `workos_user_id` links the local record to the WorkOS user, and `role`
     * carries the PRD's creator/collector distinction.
     */
    public function up(): void
    {
        Schema::create('human_artifacts_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->string('workos_user_id')->nullable()->unique();
            $table->string('role')->default('collector'); // 'creator' or 'collector'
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
        Schema::dropIfExists('human_artifacts_users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
