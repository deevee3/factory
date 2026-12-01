<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Real join/RSVP events (PRD: tpf_rsvps). Join counts are derived from
     * rows here with status 'joined'.
     */
    public function up(): void
    {
        Schema::create('tpf_rsvps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('place_id')->constrained('tpf_places')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('tpf_users')->cascadeOnDelete();
            $table->string('status', 20)->default('joined');
            $table->boolean('bring_friend')->default(false);
            $table->timestamps();

            $table->unique(['place_id', 'user_id']);
            $table->index(['place_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpf_rsvps');
    }
};
