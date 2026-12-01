<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An agent action: what the agent meant to do, what it touched, and the
     * current undo state. status is "proposed" (no effect applied),
     * "executed" (effect applied) or "undone".
     *
     * action_type is the join key to the rule tables — the rule engine cannot
     * decide reversibility without it, so it is stored on every action.
     */
    public function up(): void
    {
        Schema::create('undo_ledger_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('undo_ledger_teams')->cascadeOnDelete();
            $table->string('action_type');
            $table->string('intent');
            $table->string('target');
            $table->string('expected_effect');
            $table->string('status')->default('proposed');
            $table->boolean('reversible')->default(false);
            $table->text('undo_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('executed_at')->nullable();
            $table->timestamp('undone_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('undo_ledger_actions');
    }
};
