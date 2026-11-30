<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Stripe-backed featured listings and the pending review trail for
     * submitted items. A business can have only one featured listing per
     * item; each featured item carries its own $25/mo Stripe subscription.
     */
    public function up(): void
    {
        Schema::create('local_only_featured_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('local_only_items')->cascadeOnDelete();
            $table->foreignId('business_id')->constrained('local_only_businesses')->cascadeOnDelete();
            $table->string('stripe_subscription_id')->nullable();
            // 'pending' (checkout started, no confirmation yet), 'active',
            // 'past_due' (failed payment), 'cancelled_at_period_end' (Stripe
            // confirms 'cancelled' when the period actually ends), 'cancelled'.
            $table->string('status')->default('pending');
            $table->text('featured_story')->nullable();
            $table->timestamp('featured_until')->nullable();
            $table->timestamps();
            $table->unique(['item_id', 'business_id']);
        });

        Schema::create('local_only_submission_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('local_only_items')->cascadeOnDelete();
            // Who submitted the item, so a signed-in user can see the status
            // of their own submissions (PRD: "view their own submission status").
            $table->foreignId('user_id')->constrained('local_only_users')->cascadeOnDelete();
            $table->string('reviewer_status')->default('pending');
            $table->timestamps();
            $table->unique(['item_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('local_only_submission_reviews');
        Schema::dropIfExists('local_only_featured_listings');
    }
};
