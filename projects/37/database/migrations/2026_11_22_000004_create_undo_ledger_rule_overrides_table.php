<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Team-specific undo rule changes. An override applies only to actions
     * owned by the team that created it, and it wins over the shipped rule.
     */
    public function up(): void
    {
        Schema::create('undo_ledger_rule_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('undo_ledger_teams')->cascadeOnDelete();
            $table->string('action_type');
            $table->boolean('reversible')->default(false);
            $table->text('undo_behavior');
            $table->foreignId('created_by')->nullable()->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('undo_ledger_rule_overrides');
    }
};
