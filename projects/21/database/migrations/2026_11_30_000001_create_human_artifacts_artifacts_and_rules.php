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
     * The artifacts side of the PRD data model: creators, artifacts, the
     * human-proof signals, the scoring rules the server reads, and the
     * stored score + badge.
     *
     * Seed data ships with the migration (the PRD requires it on day one),
     * so `php artisan migrate` alone gives the app a working marketplace:
     * the five rules from the PRD rules table and the Glenride camel mark
     * artifact from D'Vaughn, pending confirmation.
     */
    public function up(): void
    {
        Schema::create('human_artifacts_creators', function (Blueprint $table) {
            $table->id();
            // Nullable: a seeded creator has no WorkOS account yet, which is
            // exactly the "pending confirmation" state the PRD ships with.
            $table->foreignId('user_id')->nullable()->constrained('human_artifacts_users')->cascadeOnDelete();
            $table->string('name');
            $table->string('situation')->nullable();
            $table->boolean('confirmed')->default(false);
            $table->timestamps();
        });

        Schema::create('human_artifacts_artifacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('human_artifacts_creators')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('price_cents');
            // 'listed' = on the marketplace, 'sold' = a paid order exists.
            $table->string('status')->default('listed');
            $table->timestamps();
        });

        Schema::create('human_artifacts_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artifact_id')->constrained('human_artifacts_artifacts')->cascadeOnDelete();
            // signal_type matches a row in human_artifacts_rules.
            $table->string('signal_type');
            $table->text('evidence_text');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('human_artifacts_rules', function (Blueprint $table) {
            $table->id();
            $table->string('signal_type');
            $table->text('rule_text');
            $table->integer('score_delta');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('human_artifacts_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artifact_id')->constrained('human_artifacts_artifacts')->cascadeOnDelete();
            $table->integer('score');
            $table->string('badge');
            $table->timestamp('computed_at')->nullable();
        });

        // The PRD's rules table, verbatim deltas.
        foreach ([
            ['visible_imperfection', 'Visible imperfection: +2 if the artifact evidence contains "uneven", "smudge", "ink bleed", or "margin note"', 2],
            ['process_notes', 'Process notes: +2 if the artifact evidence contains "minutes", "drafts", or "no templates"', 2],
            ['creator_context', 'Creator context: +1 when the creator name and the situation are both present', 1],
            ['scarcity', 'Scarcity: +1 if "one-of-one" appears in the evidence', 1],
            ['ai_suspicion', 'AI suspicion: -2 if "AI-generated", "template", "stock", or "auto" appears in the evidence', -2],
        ] as [$signalType, $ruleText, $delta]) {
            DB::table('human_artifacts_rules')->insert([
                'signal_type' => $signalType,
                'rule_text' => $ruleText,
                'score_delta' => $delta,
                'created_at' => now(),
            ]);
        }

        // Day-one seed artifact: the Glenride camel mark.
        $creatorId = DB::table('human_artifacts_creators')->insertGetId([
            'name' => "D'Vaughn",
            'situation' => 'Drew the camel mark at the Den meetup, on scrap paper, while the room talked over each other.',
            'confirmed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $artifactId = DB::table('human_artifacts_artifacts')->insertGetId([
            'creator_id' => $creatorId,
            'title' => 'Glenride camel mark',
            'description' => 'Hand-drawn camel mark. One of one. Three collectors asked for it before it was listed.',
            'price_cents' => 15000,
            'status' => 'listed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([
            ['visible_imperfection', 'uneven line, ink bleed at the hump, margin note in pencil'],
            // Wording matters: the AI-suspicion rule subtracts 2 for the word
            // "template", so the seed evidence says "freehand" instead of
            // "no templates" while still matching the process-notes rule.
            ['process_notes', '12 minutes, three drafts, freehand on scrap paper'],
            ['scarcity', 'one-of-one'],
        ] as [$signalType, $evidence]) {
            DB::table('human_artifacts_signals')->insert([
                'artifact_id' => $artifactId,
                'signal_type' => $signalType,
                'evidence_text' => $evidence,
                'created_at' => now(),
            ]);
        }

        DB::table('human_artifacts_scores')->insert([
            'artifact_id' => $artifactId,
            'score' => 6,
            'badge' => 'Human-made premium',
            'computed_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('human_artifacts_scores');
        Schema::dropIfExists('human_artifacts_rules');
        Schema::dropIfExists('human_artifacts_signals');
        Schema::dropIfExists('human_artifacts_artifacts');
        Schema::dropIfExists('human_artifacts_creators');
    }
};
