<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paid featured listing state and the weekly "what's on" line (PRD:
     * tpf_featured_listings).
     */
    public function up(): void
    {
        Schema::create('tpf_featured_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('place_id')->constrained('tpf_places')->cascadeOnDelete();
            $table->foreignId('venue_id')->constrained('tpf_venues')->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('tpf_subscriptions')->nullOnDelete();
            $table->string('weekly_line', 200)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 20)->default('inactive');
            $table->timestamps();

            $table->index(['place_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpf_featured_listings');
    }
};
