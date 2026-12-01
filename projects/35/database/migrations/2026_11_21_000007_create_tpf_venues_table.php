<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A venue host and the place it manages (PRD: tpf_venues). Venue access is
     * checked against the host's WorkOS email.
     */
    public function up(): void
    {
        Schema::create('tpf_venues', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('email')->unique();
            $table->foreignId('host_user_id')->nullable()->constrained('tpf_users')->nullOnDelete();
            $table->foreignId('place_id')->nullable()->constrained('tpf_places')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpf_venues');
    }
};
