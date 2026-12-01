<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The app's own tables: saved assessments, the rule-engine scoring trail,
     * generated checklists, and the human-review workflow. Seed rows include
     * the PRD's hardcoded sample dataset so the landing page has a real
     * sample plan on day one.
     */
    public function up(): void
    {
        Schema::create('second_act_assessments', function (Blueprint $table) {
            $table->id();
            // Nullable: the PRD's sample dataset rows have no signed-in user.
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('label')->nullable();          // e.g. "Marta"
            $table->boolean('is_sample')->default(false);
            $table->unsignedSmallInteger('age');
            // savings_band: under_10k | 10k_to_50k | over_50k
            $table->string('savings_band');
            $table->string('savings_display')->nullable(); // e.g. "$30k"
            $table->unsignedSmallInteger('health_band');    // 1-10
            $table->string('skill_keyword');
            $table->string('desired_work_keyword');
            // The PRD's "retirement_date" is the age the user plans to retire
            // at (sample dataset: 70, 75, 95), so it is stored as an integer age.
            $table->unsignedSmallInteger('retirement_age');
            $table->unsignedSmallInteger('available_hours');
            $table->unsignedInteger('income_need');        // $/month they need
            // social_connection_need: low | medium | high
            $table->string('social_connection_need');
            // risk_tolerance: low | medium | high
            $table->string('risk_tolerance');
            $table->foreignId('path_id')->nullable()->constrained('second_act_paths')->cascadeOnDelete();
            $table->string('matched_rule_label')->nullable();
            $table->unsignedInteger('income_estimate')->nullable(); // $/month, estimate only
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('second_act_path_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('second_act_assessments')->cascadeOnDelete();
            $table->foreignId('path_id')->constrained('second_act_paths')->cascadeOnDelete();
            $table->foreignId('matched_rule_id')->nullable()->constrained('second_act_rules')->cascadeOnDelete();
            $table->integer('score')->default(0);
            $table->text('why')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('assessment_id');
        });

        Schema::create('second_act_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('second_act_assessments')->cascadeOnDelete();
            $table->foreignId('path_id')->constrained('second_act_paths')->cascadeOnDelete();
            $table->string('title');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('second_act_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_id')->constrained('second_act_checklists')->cascadeOnDelete();
            // category: skill | income_experiment | social_connection | health_habit
            $table->string('category');
            $table->string('title');
            $table->unsignedSmallInteger('due_day'); // 1-30
            // status: open | done
            $table->string('status')->default('open');
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['checklist_id', 'status']);
        });

        Schema::create('second_act_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('second_act_assessments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('experiment_text');
            // status: pending | reviewed
            $table->string('status')->default('pending');
            $table->text('admin_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'status']);
        });

        Schema::create('second_act_review_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('second_act_reviews')->cascadeOnDelete();
            $table->text('note');
            $table->timestamp('created_at')->useCurrent();
        });

        // ---- Day-one seed: the PRD's hardcoded sample dataset ----
        $pathByName = [];
        foreach (DB::table('second_act_paths')->get() as $path) {
            $pathByName[$path->name] = $path->id;
        }

        $samples = [
            [
                'label' => 'Marta',
                'age' => 58,
                'savings_band' => '10k_to_50k',
                'savings_display' => '$30k',
                'health_band' => 7,
                'skill_keyword' => 'operations',
                'desired_work_keyword' => 'consulting',
                'retirement_age' => 70,
                'available_hours' => 12,
                'income_need' => 900,
                'social_connection_need' => 'medium',
                'risk_tolerance' => 'medium',
                'path_id' => $pathByName['Part-time work'],
            ],
            [
                'label' => 'Ray',
                'age' => 62,
                'savings_band' => 'over_50k',
                'savings_display' => '$60k',
                'health_band' => 8,
                'skill_keyword' => 'digital',
                'desired_work_keyword' => 'micro-business',
                'retirement_age' => 75,
                'available_hours' => 15,
                'income_need' => 630,
                'social_connection_need' => 'medium',
                'risk_tolerance' => 'high',
                'path_id' => $pathByName['Micro-business'],
            ],
            [
                'label' => 'Linda',
                'age' => 67,
                'savings_band' => 'under_10k',
                'savings_display' => '$8k',
                'health_band' => 4,
                'skill_keyword' => 'caregiving',
                'desired_work_keyword' => 'community',
                'retirement_age' => 95,
                'available_hours' => 5,
                'income_need' => 250,
                'social_connection_need' => 'high',
                'risk_tolerance' => 'low',
                'path_id' => $pathByName['Community role'],
            ],
        ];

        foreach ($samples as $sample) {
            // The sample income figures are derived from the stored formula, so
            // the sample plans on the landing page always agree with the engine.
            $formula = json_decode(
                DB::table('second_act_income_estimates')
                    ->where('path_id', $sample['path_id'])
                    ->value('formula'),
                true
            );

            $income = (int) round(
                (int) ($formula['stipend'] ?? 0)
                + $sample['available_hours'] * (int) ($formula['hourly_rate'] ?? 0) * (float) ($formula['factor'] ?? 1)
            );

            DB::table('second_act_assessments')->insert($sample + [
                'is_sample' => true,
                'income_estimate' => $income,
                'matched_rule_label' => 'Seeded sample plan',
            ]);
        }

        DB::table('second_act_seed_versions')->insert([
            ['seed_name' => 'sample_assessments', 'version' => '1'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('second_act_review_notes');
        Schema::dropIfExists('second_act_reviews');
        Schema::dropIfExists('second_act_checklist_items');
        Schema::dropIfExists('second_act_checklists');
        Schema::dropIfExists('second_act_path_scores');
        Schema::dropIfExists('second_act_assessments');
    }
};
