<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Per-room billing state. Stripe is the source of truth for the money;
     * this table is what the app shows and what the webhook reconciles. Each
     * room has its own subscription record, so a host with two rooms has two
     * billing rows.
     */
    public function up(): void
    {
        Schema::create('den_rooms_billing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('den_rooms_rooms')->cascadeOnDelete();
            $table->string('stripe_subscription_id')->nullable();
            // 'host_room' — the only paid plan ($9/mo). Free members have no row.
            $table->string('plan');
            // 'pending' (checkout started, not confirmed), 'active', 'past_due', 'cancelled'.
            $table->string('status');
            $table->timestamp('next_due_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index('room_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('den_rooms_billing');
    }
};
