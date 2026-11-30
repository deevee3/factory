<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Stripe orders (one-time, no recurring plans), the review requests they
     * unlock, and the staff notes attached to a review.
     */
    public function up(): void
    {
        Schema::create('exit_ramp_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('exit_ramp_users')->cascadeOnDelete();
            // Stripe Checkout session id.
            $table->string('stripe_order_id')->nullable();
            // 'exit_plan' ($99) or 'review' ($126).
            $table->string('plan');
            $table->decimal('amount', 10, 2);
            // 'pending', 'paid', 'failed', 'refunded'.
            $table->string('status')->default('pending');
            $table->timestamp('created_at')->nullable();
            $table->index(['user_id', 'status']);
        });

        Schema::create('exit_ramp_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('exit_ramp_users')->cascadeOnDelete();
            $table->foreignId('artifact_id')->constrained('exit_ramp_artifacts')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('exit_ramp_orders')->cascadeOnDelete();
            // 'pending', 'accepted', 'complete', 'cancelled'.
            $table->string('status')->default('pending');
            $table->timestamp('scheduled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index('status');
        });

        Schema::create('exit_ramp_review_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('exit_ramp_reviews')->cascadeOnDelete();
            $table->text('note');
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exit_ramp_review_notes');
        Schema::dropIfExists('exit_ramp_reviews');
        Schema::dropIfExists('exit_ramp_orders');
    }
};
