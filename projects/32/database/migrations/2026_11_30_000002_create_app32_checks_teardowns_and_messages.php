<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The results of the loop: what the check found (app32_checks), the
     * teardown built from it (app32_teardowns), and the outreach draft the
     * teardown produces (app32_messages).
     */
    public function up(): void
    {
        Schema::create('app32_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('target_id')->constrained('app32_targets')->cascadeOnDelete();
            $table->string('trigger_type');
            // 'triggered' = the rule fired, 'no_trigger' = fetched, rule did
            // not fire, 'fetch_failed' = the URL could not be reached,
            // 'rule_inactive' = the rule for this trigger is switched off.
            $table->string('status');
            $table->text('evidence_text');
            $table->integer('severity');
            $table->timestamp('checked_at');
            $table->timestamps();
        });

        Schema::create('app32_teardowns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('target_id')->constrained('app32_targets')->cascadeOnDelete();
            $table->string('trigger_type');
            $table->text('issue');
            $table->text('evidence');
            $table->text('why_it_matters');
            $table->text('fix');
            $table->string('estimated_impact');
            $table->timestamp('generated_at');
            $table->timestamps();
        });

        Schema::create('app32_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teardown_id')->constrained('app32_teardowns')->cascadeOnDelete();
            $table->text('body');
            // Draft -> Queued -> Sent, exactly the PRD's outreach queue states.
            $table->string('status')->default('Draft');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app32_messages');
        Schema::dropIfExists('app32_teardowns');
        Schema::dropIfExists('app32_checks');
    }
};
