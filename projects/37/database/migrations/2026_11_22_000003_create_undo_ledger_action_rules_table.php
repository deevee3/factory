<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The shipped undo rules (the PRD's "Rules and seed data" table).
     * The rule engine reads these rows to decide whether an action type can
     * be undone and what undoing it does. They are inserted here so the rules
     * ship with the app: a fresh database has them without any seeding.
     */
    public function up(): void
    {
        Schema::create('undo_ledger_action_rules', function (Blueprint $table) {
            $table->id();
            $table->string('action_type')->unique();
            $table->string('intent');
            $table->string('target');
            $table->string('expected_effect');
            $table->string('status')->default('proposed');
            $table->boolean('reversible')->default(false);
            $table->text('undo_behavior');
            $table->timestamps();
        });

        DB::table('undo_ledger_action_rules')->insert([
            [
                'action_type' => 'draft_email',
                'intent' => 'Draft reply to customer',
                'target' => 'inbox',
                'expected_effect' => 'email sent',
                'status' => 'executed',
                'reversible' => true,
                'undo_behavior' => 'recall: deletes draft, retracts sent message',
            ],
            [
                'action_type' => 'schedule_meeting',
                'intent' => 'Book follow-up',
                'target' => 'calendar',
                'expected_effect' => 'meeting added',
                'status' => 'executed',
                'reversible' => true,
                'undo_behavior' => 'reverted: removes calendar entry, notifies attendees',
            ],
            [
                'action_type' => 'move_money',
                'intent' => 'Process refund',
                'target' => 'bank',
                'expected_effect' => 'transfer executed',
                'status' => 'executed',
                'reversible' => false,
                'undo_behavior' => 'irreversible: transfer already executed',
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('undo_ledger_action_rules');
    }
};
