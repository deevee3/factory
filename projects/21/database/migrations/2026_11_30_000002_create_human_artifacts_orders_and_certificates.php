<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Orders (Stripe purchases), memberships (Stripe subscriptions, kept as
     * the app's own plan record beside Cashier's subscription tables), and
     * the certificates written when an artifact is paid for.
     *
     * orders.artifact_id and certificates.artifact_id are nullable foreign
     * keys that SET NULL on artifact deletion: the PRD requires that
     * "delete removes artifact and related orders remain visible", so a
     * deleted artifact never takes its purchase history with it.
     */
    public function up(): void
    {
        Schema::create('human_artifacts_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artifact_id')->nullable()->constrained('human_artifacts_artifacts')->nullOnDelete();
            $table->foreignId('buyer_id')->constrained('human_artifacts_users')->cascadeOnDelete();
            $table->integer('amount_cents');
            $table->string('stripe_payment_intent_id')->nullable();
            // 'pending' (Stripe not yet confirmed), 'paid', 'failed', 'refunded'.
            $table->string('status')->default('pending');
            $table->timestamps();

            $table->index(['artifact_id', 'status']);
        });

        Schema::create('human_artifacts_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('human_artifacts_users')->cascadeOnDelete();
            $table->string('stripe_subscription_id')->nullable();
            // 'free' or 'pro_collector'.
            $table->string('plan')->default('free');
            // 'pending', 'active', 'canceled', 'failed'.
            $table->string('status')->default('free');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('human_artifacts_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artifact_id')->nullable()->constrained('human_artifacts_artifacts')->nullOnDelete();
            $table->foreignId('order_id')->constrained('human_artifacts_orders')->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->timestamp('created_at')->nullable();
        });

        // Membership rows are created when a WorkOS user signs in for the
        // first time (AuthController), so every account has a plan record.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('human_artifacts_certificates');
        Schema::dropIfExists('human_artifacts_subscriptions');
        Schema::dropIfExists('human_artifacts_orders');
    }
};
