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
     * Clients, anchors, generated next actions, completion events, and the
     * sample anchor dataset the PRD shows when an org has no anchors yet.
     *
     * Completion is a completion event, never a boolean on the anchor — the
     * anchor keeps only its status (active / archived) so history survives.
     */
    public function up(): void
    {
        Schema::create('home_anchor_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('home_anchor_orgs')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('home_anchor_users')->nullOnDelete();
            $table->string('display_name');
            $table->text('housing_situation')->nullable();
            $table->text('instability_notes')->nullable();
            $table->text('desired_stability')->nullable();
            // active / inactive: staff can deactivate a client without
            // deleting the client's anchor history.
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index('org_id');
            $table->index('status');
        });

        Schema::create('home_anchor_anchors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('home_anchor_clients')->cascadeOnDelete();
            $table->string('anchor_text');
            $table->string('anchor_keyword')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index('client_id');
            $table->index('status');
        });

        Schema::create('home_anchor_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anchor_id')->constrained('home_anchor_anchors')->cascadeOnDelete();
            $table->string('action_text');
            $table->foreignId('source_rule_id')->nullable()->constrained('home_anchor_rules')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('home_anchor_completion_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anchor_id')->constrained('home_anchor_anchors')->cascadeOnDelete();
            $table->timestamp('completed_at');
            $table->foreignId('completed_by_user_id')->nullable()->constrained('home_anchor_users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('home_anchor_seed_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('home_anchor_orgs')->cascadeOnDelete();
            $table->string('anchor_text');
            $table->string('next_action');
            $table->boolean('completed')->default(false);
            $table->timestamps();
        });

        // The PRD's day-one sample anchor dataset.
        $orgId = DB::table('home_anchor_orgs')->value('id');

        DB::table('home_anchor_seed_data')->insert([
            [
                'org_id' => $orgId,
                'anchor_text' => 'Friday 7pm kitchen reset',
                'next_action' => 'Put one box of kitchen supplies in a labeled bin',
                'completed' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('home_anchor_seed_data');
        Schema::dropIfExists('home_anchor_completion_events');
        Schema::dropIfExists('home_anchor_actions');
        Schema::dropIfExists('home_anchor_anchors');
        Schema::dropIfExists('home_anchor_clients');
    }
};
