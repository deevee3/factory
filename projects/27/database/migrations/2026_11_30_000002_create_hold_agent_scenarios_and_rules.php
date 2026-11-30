<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * hold_agent_scenarios and hold_agent_rules replace the hardcoded
     * scenario data of the static prototype. Seed data ships day one:
     * the three scenarios and the four rules from the PRD, inserted here
     * so a fresh migrate gives the app working sample scenarios.
     */
    public function up(): void
    {
        Schema::create('hold_agent_scenarios', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('keywords');            // comma-separated
            $table->integer('hold_seconds');
            $table->string('outcome');
            $table->string('needs_user')->nullable();
            $table->text('transcript_seed');       // semicolon-separated sample lines
            $table->timestamp('created_at')->default(now());
        });

        Schema::create('hold_agent_rules', function (Blueprint $table) {
            $table->id();
            $table->string('keyword');
            $table->string('scenario')->nullable();
            $table->integer('hold_seconds')->default(0);
            $table->string('outcome')->nullable();
            $table->string('needs_user')->nullable();
            // alert | approve_reject | none — what the task detail shows.
            $table->string('alert_rule')->default('alert');
            $table->timestamp('created_at')->default(now());
        });

        $now = now();

        DB::table('hold_agent_scenarios')->insert([
            [
                'name' => 'Gym cancellation',
                'keywords' => 'gym, cancel, membership',
                'hold_seconds' => 187,
                'outcome' => 'Cancellation confirmed',
                'needs_user' => null,
                'transcript_seed' => 'Dialing gym support line; On hold 3:07; IVR option 2 selected; Agent says cancellation confirmed; Outcome: cancellation confirmed; Needs user: none',
                'created_at' => $now,
            ],
            [
                'name' => 'Medical bill dispute',
                'keywords' => 'medical, bill, dispute',
                'hold_seconds' => 340,
                'outcome' => 'Dispute opened',
                'needs_user' => 'Upload the bill',
                'transcript_seed' => 'Dialing medical billing line; On hold 5:40; Escalation to billing specialist; Agent asks for bill number; Outcome: dispute opened; Needs user: upload bill',
                'created_at' => $now,
            ],
            [
                'name' => 'Internet bill haggle',
                'keywords' => 'internet, provider, haggle',
                'hold_seconds' => 245,
                'outcome' => 'Offer received',
                'needs_user' => 'Approve the offer',
                'transcript_seed' => 'Dialing internet provider line; On hold 4:05; Agent asks for lower rate; Provider offers $10 discount; Outcome: offer received; Needs user: approve offer',
                'created_at' => $now,
            ],
        ]);

        DB::table('hold_agent_rules')->insert([
            [
                'keyword' => 'escalation',
                'scenario' => 'Medical bill dispute',
                'hold_seconds' => 340,
                'outcome' => 'Dispute opened',
                'needs_user' => null,
                'alert_rule' => 'alert',
                'created_at' => $now,
            ],
            [
                'keyword' => 'needs user',
                'scenario' => 'Medical bill dispute',
                'hold_seconds' => 340,
                'outcome' => 'Dispute opened',
                'needs_user' => 'Upload the bill',
                'alert_rule' => 'alert',
                'created_at' => $now,
            ],
            [
                'keyword' => 'offer',
                'scenario' => 'Internet bill haggle',
                'hold_seconds' => 245,
                'outcome' => 'Offer received',
                'needs_user' => 'Approve or reject the offer',
                'alert_rule' => 'approve_reject',
                'created_at' => $now,
            ],
            [
                'keyword' => 'confirmed',
                'scenario' => 'Gym cancellation',
                'hold_seconds' => 187,
                'outcome' => 'Cancellation confirmed',
                'needs_user' => null,
                'alert_rule' => 'none',
                'created_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hold_agent_rules');
        Schema::dropIfExists('hold_agent_scenarios');
    }
};
