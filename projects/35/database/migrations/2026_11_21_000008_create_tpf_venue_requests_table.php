<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Venue claim requests, pending admin approval (PRD: tpf_venue_requests).
     */
    public function up(): void
    {
        Schema::create('tpf_venue_requests', function (Blueprint $table) {
            $table->id();
            $table->string('venue_name', 80);
            $table->string('email');
            $table->foreignId('place_id')->nullable()->constrained('tpf_places')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpf_venue_requests');
    }
};
