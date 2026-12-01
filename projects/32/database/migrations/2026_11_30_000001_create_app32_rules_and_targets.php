<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The two tables the trigger engine reads: the rules (with their keyword
     * maps, so the PRD's rules and keyword map live in the database instead of
     * hardcoded page text) and the target URLs Maya adds.
     */
    public function up(): void
    {
        Schema::create('app32_rules', function (Blueprint $table) {
            $table->id();
            $table->string('trigger_type')->unique();
            $table->text('rule_text');
            $table->integer('severity');
            $table->boolean('active')->default(true);
            // The PRD's keyword map: what the check looks for, and the signal
            // whose absence is the trigger.
            $table->json('keywords')->default('[]');
            $table->json('missing_signals')->default('[]');
            // The fix / impact / why-it-matters lines the teardown pulls from
            // the rule row, per trigger type.
            $table->text('fix');
            $table->text('why_it_matters');
            $table->string('estimated_impact');
            $table->timestamps();
        });

        Schema::create('app32_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('app32_users')->cascadeOnDelete();
            $table->string('company');
            $table->string('url');
            $table->string('recipient_name');
            $table->string('recipient_email');
            $table->string('trigger_type');
            // 'active' = not checked yet, 'trigger_found' = a rule fired,
            // 'checked' = fetched, nothing fired.
            $table->string('status')->default('active');
            // Manual evidence for manual triggers (Missing mobile CTA).
            $table->text('evidence_note')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app32_targets');
        Schema::dropIfExists('app32_rules');
    }
};
