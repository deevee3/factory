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
     * "This went wrong" reports and the named human's response to them. The
     * incident row holds the current status and the latest response summary;
     * hookline_incident_responses is the full response history shown on the
     * deliverable detail page.
     */
    public function up(): void
    {
        Schema::create('hookline_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deliverable_id')->constrained('hookline_deliverables')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('hookline_users')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('hookline_reviewers')->nullOnDelete();
            $table->text('description');
            // 'low' | 'medium' | 'high'
            $table->string('severity')->default('medium');
            // 'open' | 'resolved' | 'closed'
            $table->string('status')->default('open');
            $table->text('requested_fix')->nullable();
            $table->text('reviewer_response')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hookline_incident_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('hookline_incidents')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('hookline_reviewers')->nullOnDelete();
            $table->text('response');
            $table->timestamps();
        });

        // Day-one seed: the incident Lena filed on the signed-off contract and
        // Maya Chen's response to it.
        $paidDeliverableId = DB::table('hookline_deliverables')->where('paid_status', 'paid')->value('id');
        $lenaId = DB::table('hookline_users')->where('workos_id', 'workos_seed_lena')->value('id');
        $mayaId = DB::table('hookline_reviewers')->where('name', 'Maya Chen')->value('id');

        DB::table('hookline_incidents')->insert([
            [
                'deliverable_id' => $paidDeliverableId,
                'user_id' => $lenaId,
                'reviewer_id' => $mayaId,
                'description' => 'The signed contract copy still shows a 6-month liability cap, not the 12 months Maya reviewed.',
                'severity' => 'high',
                'status' => 'resolved',
                'requested_fix' => 'Send the corrected contract text before signing.',
                'reviewer_response' => DB::table('hookline_seed_data')->where('field', 'Sample incident response')->value('value'),
                'resolved_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $incidentId = DB::table('hookline_incidents')->value('id');

        DB::table('hookline_incident_responses')->insert([
            [
                'incident_id' => $incidentId,
                'reviewer_id' => $mayaId,
                'response' => DB::table('hookline_seed_data')->where('field', 'Sample incident response')->value('value'),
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
        Schema::dropIfExists('hookline_incident_responses');
        Schema::dropIfExists('hookline_incidents');
    }
};
