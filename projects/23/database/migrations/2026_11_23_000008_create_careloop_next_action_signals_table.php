<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * careloop_next_action_signals: the scoring rules behind the dashboard's
     * "next action" (PRD "Next action scoring rule").
     */
    public function up(): void
    {
        Schema::create('careloop_next_action_signals', function (Blueprint $table) {
            $table->id();
            $table->string('signal'); // overdue | due_today | medication | appointment | household_or_financial | assigned | unassigned
            $table->integer('score');
            $table->timestamps();

            $table->unique('signal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('careloop_next_action_signals');
    }
};
