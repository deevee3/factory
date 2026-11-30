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
     * The three reference tables the app reads: the theater keyword rules, the
     * pattern -> deliverable mapping, and the public sample audit. The seed
     * rows are the PRD's day-one data (7 keyword rules, 6 deliverable mappings,
     * 7 sample tasks), and each sample row carries the score its category
     * produces under the PRD rule (real 0, theater 1, unclear 0.5).
     */
    public function up(): void
    {
        Schema::create('exit_ramp_rules', function (Blueprint $table) {
            $table->id();
            $table->string('keyword');
            $table->string('pattern');
            // Priority 1 wins ties, and the first matching row is used.
            $table->integer('priority')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->unique('keyword');
        });

        Schema::create('exit_ramp_deliverables', function (Blueprint $table) {
            $table->id();
            $table->string('pattern');
            $table->string('deliverable');
            $table->string('skill');
            $table->string('role');
            $table->timestamp('created_at')->nullable();
            $table->unique('pattern');
        });

        Schema::create('exit_ramp_audit_samples', function (Blueprint $table) {
            $table->id();
            $table->integer('day');
            $table->text('task_text');
            $table->string('category'); // real | theater | unclear
            $table->string('pattern')->nullable();
            $table->decimal('score', 4, 2)->default(0);
            $table->timestamp('created_at')->nullable();
        });

        foreach ([
            ['status update', 'status theater', 1],
            ['alignment meeting', 'meeting theater', 2],
            ['dashboard metrics', 'dashboard theater', 3],
            ['email chain', 'email theater', 4],
            ['visibility deck', 'visibility theater', 5],
            ['approval workflow', 'approval theater', 6],
            ['metrics', 'metrics theater', 7],
        ] as [$keyword, $pattern, $priority]) {
            DB::table('exit_ramp_rules')->insert([
                'keyword' => $keyword,
                'pattern' => $pattern,
                'priority' => $priority,
                'created_at' => now(),
            ]);
        }

        foreach ([
            ['status theater', 'one-page outcome brief showing business result', 'outcome writing', 'operations manager'],
            ['meeting theater', '15-minute decision memo with owner and deadline', 'decision design', 'product manager'],
            ['dashboard theater', 'customer problem map with one metric that changes behavior', 'metric design', 'analytics manager'],
            ['email theater', 'single-threaded action tracker with owners and due dates', 'process design', 'operations manager'],
            ['visibility theater', 'portfolio artifact: before/after case study', 'storytelling', 'product manager'],
            ['approval theater', 'decision log with criteria and outcomes', 'governance', 'operations manager'],
        ] as [$pattern, $deliverable, $skill, $role]) {
            DB::table('exit_ramp_deliverables')->insert([
                'pattern' => $pattern,
                'deliverable' => $deliverable,
                'skill' => $skill,
                'role' => $role,
                'created_at' => now(),
            ]);
        }

        foreach ([
            [1, 'Send weekly status update to leadership', 'theater'],
            [2, 'Attend alignment meeting', 'theater'],
            [3, 'Update dashboard metrics', 'theater'],
            [4, 'Email chain about ticket', 'theater'],
            [5, 'Review approval workflow', 'unclear'],
            [6, 'Build customer churn dashboard', 'real'],
            [7, 'Write customer problem map', 'real'],
        ] as [$day, $taskText, $category]) {
            $pattern = null;

            foreach (DB::table('exit_ramp_rules')->orderBy('priority')->get() as $rule) {
                if (stripos($taskText, $rule->keyword) !== false) {
                    $pattern = $rule->pattern;
                    break;
                }
            }

            DB::table('exit_ramp_audit_samples')->insert([
                'day' => $day,
                'task_text' => $taskText,
                'category' => $category,
                'pattern' => $pattern,
                'score' => ['real' => 0, 'theater' => 1, 'unclear' => 0.5][$category],
                'created_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exit_ramp_audit_samples');
        Schema::dropIfExists('exit_ramp_deliverables');
        Schema::dropIfExists('exit_ramp_rules');
    }
};
