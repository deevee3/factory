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
     * The registry and its rules. Seed rows come straight from the PRD:
     * the four ranked tool candidates, the ranking formula, the one
     * conversion rule, and the app flags. Putting the seed here means the
     * registry is populated the moment `php artisan migrate` finishes —
     * no separate seeder step.
     */
    public function up(): void
    {
        Schema::create('toolrank_tools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->integer('intent_score')->default(0);
            $table->integer('conversion_score')->default(0);
            $table->integer('ease_score')->default(0);
            $table->integer('total_score')->default(0); // computed on save
            // 'live' = ranked and shown, 'draft' = recorded but not on the landing page.
            $table->string('status')->default('live');
            $table->timestamps();
        });

        Schema::create('toolrank_rank_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_name');
            $table->string('formula');
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('toolrank_conversion_rules', function (Blueprint $table) {
            $table->id();
            $table->string('condition');
            $table->string('cta_text');
            $table->decimal('price', 10, 2);
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('toolrank_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value');
            $table->timestamp('updated_at')->useCurrent();
        });

        // Seed: the four ranked tool candidates from the PRD ranking table.
        foreach ([
            ['Freelancer Hourly Rate Calculator', 'freelancer-hourly-rate-calculator', 3, 3, 3],
            ['Freelancer project pricing template', 'freelancer-project-pricing-template', 2, 3, 2],
            ['Freelancer ad revenue estimator', 'freelancer-ad-revenue-estimator', 2, 2, 2],
            ['Freelancer shipping cost calculator', 'freelancer-shipping-cost-calculator', 1, 2, 2],
        ] as [$name, $slug, $intent, $conversion, $ease]) {
            DB::table('toolrank_tools')->insert([
                'name' => $name,
                'slug' => $slug,
                'intent_score' => $intent,
                'conversion_score' => $conversion,
                'ease_score' => $ease,
                'total_score' => $intent + $conversion + $ease,
                'status' => 'live',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('toolrank_rank_rules')->insert([
            'rule_name' => 'Total score',
            'formula' => 'total_score = intent_score + conversion_score + ease_score',
            'active' => true,
        ]);

        // Exactly one conversion rule: a valid calculator result shows one CTA.
        DB::table('toolrank_conversion_rules')->insert([
            'condition' => 'valid_calculation',
            'cta_text' => 'Get the pricing template — $19',
            'price' => 19.00,
            'active' => true,
        ]);

        DB::table('toolrank_settings')->insert([
            ['key' => 'template_pack_unlocked', 'value' => 'false', 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('toolrank_settings');
        Schema::dropIfExists('toolrank_conversion_rules');
        Schema::dropIfExists('toolrank_rank_rules');
        Schema::dropIfExists('toolrank_tools');
    }
};
