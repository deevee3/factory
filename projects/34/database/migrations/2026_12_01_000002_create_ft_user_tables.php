<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The user-side tables from the PRD: saved items, swaps, weekly plans and
     * their steps, feeling logs, and the app-side Stripe subscription record.
     * Everything the user produces lives in the shared database, not in the
     * browser.
     */
    public function up(): void
    {
        Schema::create('ft_user_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('ft_users')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('ft_items')->cascadeOnDelete();
            $table->timestamp('saved_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'item_id']);
        });

        Schema::create('ft_swaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('ft_users')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('ft_items')->cascadeOnDelete();
            $table->string('swap_text');
            $table->date('start_date')->nullable();
            // 'planned' until a plan is built, then 'active', 'completed', or 'skipped'.
            $table->string('status')->default('planned');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('ft_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('ft_users')->cascadeOnDelete();
            $table->date('week_start');
            // Reminder fields: the day the app nudges the user to check the plan.
            $table->string('reminder_day')->default('monday');
            $table->timestamps();
            $table->index(['user_id', 'week_start']);
        });

        Schema::create('ft_plan_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('ft_plans')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('ft_items')->cascadeOnDelete();
            $table->string('swap_text');
            $table->date('due_date')->nullable();
            $table->string('status')->default('todo'); // 'todo' or 'done'
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ft_feeling_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('ft_users')->cascadeOnDelete();
            $table->foreignId('swap_id')->constrained('ft_swaps')->cascadeOnDelete();
            $table->integer('energy');
            $table->integer('digestion');
            $table->integer('skin');
            $table->integer('mood');
            $table->text('note')->nullable();
            $table->timestamp('logged_at');
            $table->timestamps();
            $table->index(['user_id', 'logged_at']);
        });

        Schema::create('ft_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('ft_users')->cascadeOnDelete();
            $table->string('stripe_subscription_id')->nullable();
            $table->string('stripe_customer_id')->nullable();
            // 'pending' while Checkout is open, then 'active', 'failed', or 'cancelled'.
            $table->string('status')->default('pending');
            $table->string('plan')->default('pilot');
            $table->integer('price_cents')->default(900); // $9/mo Pilot, per the PRD
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ft_subscriptions');
        Schema::dropIfExists('ft_feeling_logs');
        Schema::dropIfExists('ft_plan_steps');
        Schema::dropIfExists('ft_plans');
        Schema::dropIfExists('ft_swaps');
        Schema::dropIfExists('ft_user_items');
    }
};
