<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The vocabulary of the app: the three second-act paths, the stored
     * scoring rules the engine evaluates in priority order, the keyword map,
     * and the income formulas. Seed rows are the PRD's day-one data, so a
     * fresh install has a working rule engine without an extra seeder step.
     */
    public function up(): void
    {
        Schema::create('second_act_paths', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('second_act_rules', function (Blueprint $table) {
            $table->id();
            // JSON condition the RuleEngine evaluates, e.g.
            // {"logic":"or","clauses":[{"field":"health_band","op":"lte","value":4}]}
            $table->json('condition');
            $table->string('condition_label')->nullable();
            $table->foreignId('path_id')->constrained('second_act_paths')->cascadeOnDelete();
            $table->integer('priority')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index('priority');
        });

        Schema::create('second_act_keywords', function (Blueprint $table) {
            $table->id();
            $table->string('keyword');
            $table->foreignId('path_id')->constrained('second_act_paths')->cascadeOnDelete();
            // Optional JSON conditions this keyword only counts when met.
            $table->json('condition')->nullable();
            $table->string('condition_label')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('keyword');
        });

        Schema::create('second_act_income_estimates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('path_id')->constrained('second_act_paths')->cascadeOnDelete();
            // Machine-readable formula: stipend + hours * hourly_rate * factor
            $table->json('formula');
            $table->string('formula_label');
            $table->string('example_estimate');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('second_act_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value');
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('second_act_seed_versions', function (Blueprint $table) {
            $table->id();
            $table->string('seed_name');
            $table->string('version');
            $table->timestamp('loaded_at')->useCurrent();
        });

        // ---- Day-one seed: the PRD's rules, keyword map, and formulas ----
        $paths = [
            'A' => ['name' => 'Part-time work', 'description' => 'Paid hours you can control: consulting, part-time roles, freelance gigs.'],
            'B' => ['name' => 'Micro-business', 'description' => 'A small business you build yourself: an offer, customers, and pricing.'],
            'C' => ['name' => 'Community role', 'description' => 'Contribution through local organizations, caregiving, and volunteering.'],
        ];

        foreach ($paths as $path) {
            DB::table('second_act_paths')->insert($path);
        }

        $pathIds = [];
        foreach (DB::table('second_act_paths')->orderBy('id')->get() as $path) {
            $pathIds[$path->name] = $path->id;
        }

        $rules = [
            [
                'condition' => ['logic' => 'or', 'clauses' => [
                    ['field' => 'health_band', 'op' => 'lte', 'value' => 4],
                    ['field' => 'available_hours', 'op' => 'lte', 'value' => 5],
                ]],
                'condition_label' => 'Health 4 or below, or 5 or fewer hours available',
                'path_id' => $pathIds['Community role'],
                'priority' => 1,
            ],
            [
                'condition' => ['logic' => 'and', 'clauses' => [
                    ['field' => 'savings_band', 'op' => 'in', 'value' => ['over_50k']],
                    ['field' => 'risk_tolerance', 'op' => 'in', 'value' => ['medium', 'high']],
                    ['field' => 'skill_keyword', 'op' => 'in', 'value' => ['operations', 'consulting', 'digital', 'trades']],
                    ['field' => 'available_hours', 'op' => 'gte', 'value' => 11],
                ]],
                'condition_label' => 'Savings over $50k, medium/high risk, operations/consulting/digital/trades skill, 11+ hours',
                'path_id' => $pathIds['Micro-business'],
                'priority' => 2,
            ],
            [
                'condition' => ['logic' => 'and', 'clauses' => [
                    ['field' => 'savings_band', 'op' => 'in', 'value' => ['10k_to_50k']],
                    ['field' => 'skill_keyword', 'op' => 'in', 'value' => ['operations', 'consulting', 'digital', 'trades', 'teaching']],
                    ['field' => 'available_hours', 'op' => 'gte', 'value' => 6],
                ]],
                'condition_label' => 'Savings $10k-$50k, work skill keyword, 6+ hours available',
                'path_id' => $pathIds['Part-time work'],
                'priority' => 3,
            ],
            [
                'condition' => ['logic' => 'and', 'clauses' => [
                    ['field' => 'savings_band', 'op' => 'in', 'value' => ['under_10k']],
                    ['logic' => 'or', 'clauses' => [
                        ['field' => 'skill_keyword', 'op' => 'in', 'value' => ['caregiving', 'community', 'volunteering']],
                        ['field' => 'social_connection_need', 'op' => 'eq', 'value' => 'high'],
                    ]],
                ]],
                'condition_label' => 'Savings under $10k with a caregiving/community/volunteering skill, or a high need for connection',
                'path_id' => $pathIds['Community role'],
                'priority' => 4,
            ],
            [
                'condition' => ['logic' => 'and', 'clauses' => [
                    ['field' => 'skill_keyword', 'op' => 'in', 'value' => ['operations', 'consulting', 'digital', 'trades', 'teaching']],
                ]],
                'condition_label' => 'Otherwise: a work skill keyword points to part-time work',
                'path_id' => $pathIds['Part-time work'],
                'priority' => 5,
            ],
            [
                'condition' => ['logic' => 'and', 'clauses' => []],
                'condition_label' => 'Otherwise: community role',
                'path_id' => $pathIds['Community role'],
                'priority' => 6,
            ],
        ];

        foreach ($rules as $rule) {
            DB::table('second_act_rules')->insert([
                'condition' => json_encode($rule['condition']),
                'condition_label' => $rule['condition_label'],
                'path_id' => $rule['path_id'],
                'priority' => $rule['priority'],
            ]);
        }

        $microBusinessCondition = [
            'logic' => 'and',
            'clauses' => [
                ['field' => 'savings_band', 'op' => 'in', 'value' => ['over_50k']],
                ['field' => 'risk_tolerance', 'op' => 'in', 'value' => ['medium', 'high']],
                ['field' => 'available_hours', 'op' => 'gte', 'value' => 11],
            ],
        ];
        $microBusinessLabel = 'Micro-business if savings > $50k, risk medium/high, 11+ hours';

        $keywords = [
            ['keyword' => 'operations', 'path_id' => $pathIds['Part-time work'], 'condition' => null, 'condition_label' => null],
            ['keyword' => 'consulting', 'path_id' => $pathIds['Part-time work'], 'condition' => null, 'condition_label' => null],
            ['keyword' => 'digital', 'path_id' => $pathIds['Part-time work'], 'condition' => null, 'condition_label' => null],
            ['keyword' => 'trades', 'path_id' => $pathIds['Part-time work'], 'condition' => null, 'condition_label' => null],
            ['keyword' => 'teaching', 'path_id' => $pathIds['Part-time work'], 'condition' => null, 'condition_label' => null],
            ['keyword' => 'part-time', 'path_id' => $pathIds['Part-time work'], 'condition' => null, 'condition_label' => null],
            ['keyword' => 'freelance', 'path_id' => $pathIds['Part-time work'], 'condition' => null, 'condition_label' => null],
            ['keyword' => 'operations', 'path_id' => $pathIds['Micro-business'], 'condition' => $microBusinessCondition, 'condition_label' => $microBusinessLabel],
            ['keyword' => 'consulting', 'path_id' => $pathIds['Micro-business'], 'condition' => $microBusinessCondition, 'condition_label' => $microBusinessLabel],
            ['keyword' => 'digital', 'path_id' => $pathIds['Micro-business'], 'condition' => $microBusinessCondition, 'condition_label' => $microBusinessLabel],
            ['keyword' => 'trades', 'path_id' => $pathIds['Micro-business'], 'condition' => $microBusinessCondition, 'condition_label' => $microBusinessLabel],
            ['keyword' => 'micro-business', 'path_id' => $pathIds['Micro-business'], 'condition' => $microBusinessCondition, 'condition_label' => $microBusinessLabel],
            ['keyword' => 'caregiving', 'path_id' => $pathIds['Community role'], 'condition' => null, 'condition_label' => null],
            ['keyword' => 'community', 'path_id' => $pathIds['Community role'], 'condition' => null, 'condition_label' => null],
            ['keyword' => 'volunteering', 'path_id' => $pathIds['Community role'], 'condition' => null, 'condition_label' => null],
            ['keyword' => 'travel', 'path_id' => $pathIds['Community role'], 'condition' => null, 'condition_label' => null],
            ['keyword' => 'learning', 'path_id' => $pathIds['Community role'], 'condition' => null, 'condition_label' => null],
        ];

        foreach ($keywords as $keyword) {
            DB::table('second_act_keywords')->insert([
                'keyword' => $keyword['keyword'],
                'path_id' => $keyword['path_id'],
                'condition' => $keyword['condition'] === null ? null : json_encode($keyword['condition']),
                'condition_label' => $keyword['condition_label'],
            ]);
        }

        $incomeEstimates = [
            [
                'path_id' => $pathIds['Part-time work'],
                'formula' => ['stipend' => 0, 'hourly_rate' => 75, 'factor' => 1.0,
                    'assumptions' => 'Assumes paid part-time hours at $75/hr, and that the hours you reported are actually available every week.'],
                'formula_label' => 'hours × hourly rate',
                'example_estimate' => '12 hrs × $75/hr = $900/mo (estimate)',
            ],
            [
                'path_id' => $pathIds['Micro-business'],
                'formula' => ['stipend' => 0, 'hourly_rate' => 60, 'factor' => 0.7,
                    'assumptions' => 'Assumes a small business keeps about 70% of gross hourly value after costs, taxes, and non-paying time.'],
                'formula_label' => 'hours × hourly rate × 0.7',
                'example_estimate' => '12 hrs × $75/hr × 0.7 = $630/mo (estimate)',
            ],
            [
                'path_id' => $pathIds['Community role'],
                'formula' => ['stipend' => 200, 'hourly_rate' => 25, 'factor' => 0.2,
                    'assumptions' => 'Assumes a $200 monthly stipend plus a small paid component from community or caregiving hours.'],
                'formula_label' => 'stipend + hours × hourly rate × 0.2',
                'example_estimate' => '$200 stipend + 10 hrs × $25/hr × 0.2 = $250/mo (estimate)',
            ],
        ];

        foreach ($incomeEstimates as $estimate) {
            DB::table('second_act_income_estimates')->insert([
                'path_id' => $estimate['path_id'],
                'formula' => json_encode($estimate['formula']),
                'formula_label' => $estimate['formula_label'],
                'example_estimate' => $estimate['example_estimate'],
            ]);
        }

        DB::table('second_act_seed_versions')->insert([
            ['seed_name' => 'paths', 'version' => '1'],
            ['seed_name' => 'rules', 'version' => '1'],
            ['seed_name' => 'keywords', 'version' => '1'],
            ['seed_name' => 'income_estimates', 'version' => '1'],
            ['seed_name' => 'checklist_templates', 'version' => '1'],
        ]);

        // Staff allowlist for the admin review queue, stored in app settings per
        // the PRD role check. Replace the placeholder with real WorkOS emails.
        DB::table('second_act_app_settings')->insert([
            'key' => 'staff_emails',
            'value' => env('STAFF_EMAILS', 'staff@example.com'),
        ]);

        // Default 30-day checklist templates, one item per category per path.
        // The Checklist model expands these into 30 dated items.
        DB::table('second_act_app_settings')->insert([
            'key' => 'checklist_templates',
            'value' => json_encode([
                'Part-time work' => [
                    'skill' => 'Update résumé and LinkedIn',
                    'income_experiment' => 'Apply to 3 part-time roles',
                    'social_connection' => 'Join 1 professional group',
                    'health_habit' => 'Walk 20 minutes daily',
                ],
                'Micro-business' => [
                    'skill' => 'Define offer and pricing',
                    'income_experiment' => 'Test 3 customer conversations',
                    'social_connection' => 'Join 1 local business group',
                    'health_habit' => 'Track sleep 7 nights',
                ],
                'Community role' => [
                    'skill' => 'Identify local organization',
                    'income_experiment' => 'Volunteer 2 hours',
                    'social_connection' => 'Attend 1 community meeting',
                    'health_habit' => 'Stretch 10 minutes daily',
                ],
            ]),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('second_act_seed_versions');
        Schema::dropIfExists('second_act_app_settings');
        Schema::dropIfExists('second_act_income_estimates');
        Schema::dropIfExists('second_act_keywords');
        Schema::dropIfExists('second_act_rules');
        Schema::dropIfExists('second_act_paths');
    }
};
