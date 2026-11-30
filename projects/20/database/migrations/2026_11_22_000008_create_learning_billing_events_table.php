<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Every Stripe webhook SprintLoop handles is recorded here for audit.
     */
    public function up(): void
    {
        Schema::create('learning_billing_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->nullable()
                ->constrained('learning_subscriptions')->cascadeOnDelete();
            $table->string('event_type');
            $table->string('stripe_event_id')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();

            $table->index('event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_billing_events');
    }
};
