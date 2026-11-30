<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The app's own billing state, written by the checkout flow and kept
     * in sync by the Stripe webhook listener. Cashier keeps its own
     * `subscriptions` table (shipped by the starter kit); this is the
     * plan/status record the app reads for access decisions.
     */
    public function up(): void
    {
        Schema::create('learning_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('learning_users')->cascadeOnDelete();
            $table->string('stripe_customer_id')->nullable();
            $table->string('stripe_subscription_id')->nullable();
            $table->string('plan');
            $table->string('status');
            $table->timestamp('current_period_end')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_subscriptions');
    }
};
