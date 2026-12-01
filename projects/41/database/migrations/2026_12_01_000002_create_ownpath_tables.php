<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * OwnPath's own tables (PRD data model). They live in this app's schema
     * inside the shared iMac Postgres, and in database/database.sqlite when
     * SHARED_DB_ENABLED=false.
     */
    public function up(): void
    {
        Schema::create('ownpath_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('expense_name');
            $table->decimal('monthly_cost', 10, 2);
            $table->string('keyword')->nullable();
            $table->integer('equity_share')->default(10);
            $table->text('next_action');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'active']);
        });

        Schema::create('ownpath_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('expense_id')->constrained('ownpath_expenses')->cascadeOnDelete();
            $table->decimal('estimated_equity', 10, 2);
            $table->integer('ownership_score');
            $table->text('next_action');
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index('user_id');
        });

        Schema::create('ownpath_plan_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('ownpath_plans')->cascadeOnDelete();
            $table->string('action_name');
            $table->boolean('done')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ownpath_progress_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('ownpath_plans')->cascadeOnDelete();
            $table->integer('month_number');
            $table->text('notes');
            $table->integer('score_snapshot');
            $table->timestamps();
        });

        Schema::create('ownpath_keyword_rules', function (Blueprint $table) {
            $table->id();
            $table->string('keyword')->unique();
            $table->integer('equity_share');
            $table->text('next_action');
            // Seed checklist steps for this keyword, in plan order.
            $table->text('default_actions');
        });

        Schema::create('ownpath_sample_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_name');
            $table->decimal('monthly_cost', 10, 2);
            $table->string('keyword');
            $table->integer('equity_share');
            $table->decimal('estimated_equity', 10, 2);
            $table->integer('ownership_score');
            $table->text('next_action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ownpath_sample_expenses');
        Schema::dropIfExists('ownpath_keyword_rules');
        Schema::dropIfExists('ownpath_progress_reviews');
        Schema::dropIfExists('ownpath_plan_actions');
        Schema::dropIfExists('ownpath_plans');
        Schema::dropIfExists('ownpath_expenses');
    }
};
