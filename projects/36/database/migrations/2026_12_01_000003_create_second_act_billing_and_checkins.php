<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Billing access and the monthly check-in loop, plus the Stripe event log
     * and the assessment-open trail.
     */
    public function up(): void
    {
        Schema::create('second_act_plan_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // plan_type: free | full_plan | monthly
            $table->string('plan_type');
            $table->string('stripe_product_id')->nullable();
            $table->string('stripe_price_id')->nullable();
            $table->string('stripe_subscription_id')->nullable();
            // status: active | past_due | canceled | inactive
            $table->string('status')->default('active');
            $table->timestamp('unlocked_at')->nullable();
            // Null for a one-time full plan (it never expires). Used for the
            // monthly grace period and cancelled subscriptions.
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'plan_type']);
        });

        Schema::create('second_act_stripe_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('type');
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('second_act_monthly_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_id')->nullable()->constrained('second_act_assessments')->cascadeOnDelete();
            $table->string('month'); // YYYY-MM
            $table->text('progress_summary');
            $table->text('next_action');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'month']);
        });

        Schema::create('second_act_monthly_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('month'); // YYYY-MM
            $table->date('due_date');
            // status: pending | done
            $table->string('status')->default('pending');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'month']);
        });

        Schema::create('second_act_assessment_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_id')->constrained('second_act_assessments')->cascadeOnDelete();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('second_act_assessment_history');
        Schema::dropIfExists('second_act_monthly_reminders');
        Schema::dropIfExists('second_act_monthly_checkins');
        Schema::dropIfExists('second_act_stripe_events');
        Schema::dropIfExists('second_act_plan_access');
    }
};
