<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The audit trail for the outreach queue (app32_outreach_events: send,
     * mark-sent, export, edit) and the plan mirror the Stripe webhook writes
     * (app32_plan_states), which is what the app checks before enabling paid
     * features.
     */
    public function up(): void
    {
        Schema::create('app32_outreach_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('app32_messages')->cascadeOnDelete();
            // 'queued', 'sent', 'mark_sent', 'exported', 'edited', 'send_failed'
            $table->string('action');
            $table->string('actor');
            $table->timestamps();
        });

        Schema::create('app32_plan_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('app32_users')->cascadeOnDelete();
            $table->string('plan')->default('Free');      // 'Free' or 'Pilot'
            $table->string('status')->default('free');    // free | pending | active | failed | cancelled
            $table->string('stripe_subscription_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app32_plan_states');
        Schema::dropIfExists('app32_outreach_events');
    }
};
