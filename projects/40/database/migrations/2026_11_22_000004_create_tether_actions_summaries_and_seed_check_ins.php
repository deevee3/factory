<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * tether_actions (rule-based suggested actions), tether_summaries (weekly
     * and monthly summaries with the stored scores), and tether_seed_check_ins
     * (the pilot couple's day-one sample data).
     */
    public function up(): void
    {
        Schema::create('tether_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('couple_id')->constrained('tether_couples')->cascadeOnDelete();
            $table->foreignId('rule_id')->nullable()->constrained('tether_rules')->cascadeOnDelete();
            $table->string('action_type');
            $table->text('action_text');
            $table->date('due_date')->nullable();
            // 'pending' or 'completed'.
            $table->string('status')->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->text('reflection')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('tether_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('couple_id')->constrained('tether_couples')->cascadeOnDelete();
            // 'weekly' or 'monthly'.
            $table->string('type');
            $table->date('week_start');
            $table->date('week_end');
            $table->integer('relationship_score');
            $table->integer('stress_score');
            $table->integer('mood_score');
            $table->integer('conflict_score');
            $table->text('summary_text');
            // 'pending' or 'reviewed' — staff review of paid monthly summaries.
            $table->string('review_status')->default('pending');
            $table->string('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['couple_id', 'type', 'week_start']);
        });

        Schema::create('tether_seed_check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('couple_id')->constrained('tether_couples')->cascadeOnDelete();
            $table->date('day');
            $table->unsignedTinyInteger('partner_a_mood');
            $table->unsignedTinyInteger('partner_a_stress');
            $table->text('partner_a_concern')->nullable();
            $table->text('partner_a_need')->nullable();
            $table->unsignedTinyInteger('partner_b_mood');
            $table->unsignedTinyInteger('partner_b_stress');
            $table->text('partner_b_concern')->nullable();
            $table->text('partner_b_need')->nullable();
            $table->text('conflict_text')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tether_seed_check_ins');
        Schema::dropIfExists('tether_summaries');
        Schema::dropIfExists('tether_actions');
    }
};
