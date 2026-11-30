<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tokenized installer downloads and the license event trail.
     */
    public function up(): void
    {
        Schema::create('ownpack_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained('ownpack_licenses')->cascadeOnDelete();
            $table->string('token')->unique();
            $table->string('file_path');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
        });

        Schema::create('ownpack_license_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained('ownpack_licenses')->cascadeOnDelete();
            $table->string('event_type'); // issued | downloaded | revoked | reissued
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ownpack_license_events');
        Schema::dropIfExists('ownpack_downloads');
    }
};
