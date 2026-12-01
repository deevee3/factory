<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The append-only audit trail: one row per create, execute, undo, block,
     * export or delete, with who did it and the status before/after. Nothing
     * in the app updates or deletes these rows.
     *
     * team_id is stored on every event so team-level events (a webhook export,
     * a billing change, a delete) can be filtered by team and never leak into
     * another team's trail.
     */
    public function up(): void
    {
        Schema::create('undo_ledger_audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('action_id')->nullable()->constrained('undo_ledger_actions')->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('undo_ledger_teams')->cascadeOnDelete();
            $table->string('event_type');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status_before')->nullable();
            $table->string('status_after')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('undo_ledger_audit_events');
    }
};
