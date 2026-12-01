<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The simulated effect of an executed action (a mock inbox, calendar or
     * bank entry). state is "applied" after execute and "reversed" after undo.
     * There are no live inbox/calendar/bank integrations — the PRD keeps the
     * effects inside the app.
     */
    public function up(): void
    {
        Schema::create('undo_ledger_action_effects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('action_id')->constrained('undo_ledger_actions')->cascadeOnDelete();
            $table->string('effect_type');
            $table->json('payload');
            $table->string('state')->default('applied');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('undo_ledger_action_effects');
    }
};
