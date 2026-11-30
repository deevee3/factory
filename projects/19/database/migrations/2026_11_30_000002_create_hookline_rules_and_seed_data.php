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
     * The rule tables that replace the static page's hard-coded keyword maps:
     *   rule_type 'deliverable_type' — keyword -> deliverable type
     *   rule_type 'liability'        — risk level -> human panel, liability
     *                                     statement, and what happens on an
     *                                     incident
     * plus hookline_seed_data, the sample values shipped on day one.
     */
    public function up(): void
    {
        Schema::create('hookline_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_type'); // 'deliverable_type' | 'liability'
            $table->string('keyword')->nullable();
            $table->string('deliverable_type')->nullable();
            $table->string('liability_statement')->nullable();
            $table->string('incident_behavior')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('hookline_seed_data', function (Blueprint $table) {
            $table->id();
            $table->string('field');
            $table->string('value');
            $table->timestamps();
        });

        // Laravel ksorts each row and builds one multi-row INSERT from the
        // first row's columns, so every row in a single insert must carry the
        // same keys. The two rule types are inserted separately for that reason.
        DB::table('hookline_rules')->insert([
            ['rule_type' => 'deliverable_type', 'keyword' => 'vendor contract, contract, vendor', 'deliverable_type' => 'Vendor contract draft', 'liability_statement' => null, 'incident_behavior' => 'Incident form opens and saves incident to database', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['rule_type' => 'deliverable_type', 'keyword' => 'scan, medical, radiology', 'deliverable_type' => 'Medical scan summary', 'liability_statement' => null, 'incident_behavior' => 'Incident form opens and saves incident to database', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['rule_type' => 'deliverable_type', 'keyword' => 'financial, investment, loan', 'deliverable_type' => 'Financial advice summary', 'liability_statement' => null, 'incident_behavior' => 'Incident form opens and saves incident to database', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['rule_type' => 'deliverable_type', 'keyword' => 'project plan, schedule', 'deliverable_type' => 'Project plan summary', 'liability_statement' => null, 'incident_behavior' => 'Incident form opens and saves incident to database', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['rule_type' => 'deliverable_type', 'keyword' => 'compliance, audit', 'deliverable_type' => 'Compliance review summary', 'liability_statement' => null, 'incident_behavior' => 'Incident form opens and saves incident to database', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['rule_type' => 'deliverable_type', 'keyword' => 'anything else', 'deliverable_type' => 'Vendor contract draft', 'liability_statement' => null, 'incident_behavior' => 'Incident form opens and saves incident to database', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('hookline_rules')->insert([
            ['rule_type' => 'liability', 'keyword' => 'AI draft only', 'deliverable_type' => null, 'liability_statement' => 'No human liability in this sample', 'incident_behavior' => 'Incident form opens and saves incident to database', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['rule_type' => 'liability', 'keyword' => 'human review', 'deliverable_type' => null, 'liability_statement' => 'Sample human reviewed this deliverable; no real liability in this prototype', 'incident_behavior' => 'Incident form opens and saves incident to database', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['rule_type' => 'liability', 'keyword' => 'human accountable', 'deliverable_type' => null, 'liability_statement' => 'Sample human is accountable for this sample deliverable', 'incident_behavior' => 'Incident form opens and saves incident to database', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('hookline_seed_data')->insert([
            ['field' => 'Sample AI draft', 'value' => 'Vendor contract draft: Section 3 limits liability to 12 months and requires 30-day notice for termination.', 'created_at' => now(), 'updated_at' => now()],
            ['field' => 'Sample human name', 'value' => 'Maya Chen', 'created_at' => now(), 'updated_at' => now()],
            ['field' => 'Sample human role', 'value' => 'Operations Reviewer', 'created_at' => now(), 'updated_at' => now()],
            ['field' => 'Sample review status', 'value' => 'Reviewed', 'created_at' => now(), 'updated_at' => now()],
            ['field' => 'Sample liability statement', 'value' => 'I am accountable for this sample deliverable.', 'created_at' => now(), 'updated_at' => now()],
            ['field' => 'Sample incident response', 'value' => 'Maya Chen will review the issue and provide a fix.', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hookline_seed_data');
        Schema::dropIfExists('hookline_rules');
    }
};
