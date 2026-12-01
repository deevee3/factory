<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stripe webhook audit trail and idempotency guard (PRD: tpf_webhook_events).
     */
    public function up(): void
    {
        Schema::create('tpf_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_event_id')->unique();
            $table->string('event_type', 100);
            $table->timestamp('processed_at');
            $table->text('payload_json');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpf_webhook_events');
    }
};
