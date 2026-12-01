<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stripe billing state per venue (PRD: tpf_subscriptions). Written by the
     * Stripe webhook listener in AppServiceProvider. Cashier's own
     * `subscriptions` table (from the kit) is what drives Checkout; this one is
     * the venue-scoped record the app reads for the featured badge.
     */
    public function up(): void
    {
        Schema::create('tpf_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained('tpf_venues')->cascadeOnDelete();
            $table->string('stripe_customer_id')->nullable();
            $table->string('stripe_subscription_id')->nullable()->unique();
            $table->string('plan', 60)->default('featured');
            $table->string('status', 20)->default('active');
            $table->integer('price_cents')->default(0);
            $table->timestamps();

            $table->index(['venue_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpf_subscriptions');
    }
};
