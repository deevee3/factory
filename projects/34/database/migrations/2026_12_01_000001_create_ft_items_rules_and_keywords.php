<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The rule tables and the item database, seeded with the PRD's day-one
     * dataset: the five risk-score rules (each +1), the keyword-to-flag map,
     * and the 15 sample items. The PRD's seed table also flags plastic
     * exposure separately from packaging, so that rule row exists too — it is
     * what makes the PRD's plastic bottle/container scores add up.
     *
     * Seeding happens here rather than in a separate seeder command so that
     * `php artisan migrate` alone gives the app a working item database on the
     * first deploy.
     */
    public function up(): void
    {
        Schema::create('ft_rules', function (Blueprint $table) {
            $table->id();
            $table->string('flag_name')->unique();
            $table->integer('score_value')->default(1);
            $table->string('description');
            $table->timestamps();
        });

        Schema::create('ft_keyword_rules', function (Blueprint $table) {
            $table->id();
            $table->string('keyword');
            $table->string('flag_name');
            $table->timestamps();
            $table->index('keyword');
        });

        Schema::create('ft_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('flags_json');
            $table->integer('score')->default(0);
            $table->string('concern_text');
            $table->string('safer_swap');
            // 'sample' = free-tier items, 'seed' = the rest of the shipped
            // database (Pilot plan), 'user' = added by a signed-in user.
            $table->string('source_type')->default('seed');
            $table->timestamps();
            $table->index('source_type');
        });

        foreach ([
            ['ultra-processed', 1, 'Factory-made food with a long ingredient list.'],
            ['additives', 1, 'Artificial colours, flavours, preservatives or sweeteners.'],
            ['plastic packaging', 1, 'Sold in plastic: bottles, wraps, trays, containers.'],
            ['plastic exposure', 1, 'Plastic that touches the food directly, including liners.'],
            ['high sugar', 1, 'Syrup, sugar, juice, soda, or sweetened treats.'],
            ['inflammatory ingredients', 1, 'Seed oils, margarine, shortening, or deep frying.'],
        ] as [$flag, $value, $description]) {
            DB::table('ft_rules')->insert([
                'flag_name' => $flag,
                'score_value' => $value,
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $keywords = [
            ['cereal', 'ultra-processed'],
            ['snack', 'ultra-processed'],
            ['pizza', 'ultra-processed'],
            ['chips', 'ultra-processed'],
            ['bread', 'ultra-processed'],
            ['deli', 'ultra-processed'],
            ['instant', 'ultra-processed'],
            ['frozen', 'ultra-processed'],
            ['protein bar', 'ultra-processed'],
            ['artificial', 'additives'],
            ['flavor', 'additives'],
            ['colour', 'additives'],
            ['color', 'additives'],
            ['preservative', 'additives'],
            ['sweetener', 'additives'],
            ['plastic', 'plastic packaging'],
            ['bottle', 'plastic packaging'],
            ['wrap', 'plastic packaging'],
            ['container', 'plastic packaging'],
            ['microwave', 'plastic packaging'],
            // Plastic that touches food counts as exposure too — this is what
            // makes the PRD's plastic bottle and container scores add up to 2.
            ['plastic', 'plastic exposure'],
            ['bottle', 'plastic exposure'],
            ['wrap', 'plastic exposure'],
            ['container', 'plastic exposure'],
            ['microwave', 'plastic exposure'],
            ['syrup', 'high sugar'],
            ['sugar', 'high sugar'],
            ['sweet', 'high sugar'],
            ['juice', 'high sugar'],
            ['soda', 'high sugar'],
            ['ice cream', 'high sugar'],
            ['seed oil', 'inflammatory ingredients'],
            ['margarine', 'inflammatory ingredients'],
            ['shortening', 'inflammatory ingredients'],
            ['fried', 'inflammatory ingredients'],
        ];

        foreach ($keywords as [$keyword, $flag]) {
            DB::table('ft_keyword_rules')->insert([
                'keyword' => $keyword,
                'flag_name' => $flag,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // The 15 items from the PRD. Scores are the sum of the flags' rule
        // values, so the stored score always matches what the rule engine
        // computes from the same flags.
        $items = [
            ['Breakfast cereal', ['ultra-processed', 'additives', 'high sugar'], 'Oats or eggs', 'sample'],
            ['Flavored yogurt', ['ultra-processed', 'additives', 'high sugar'], 'Plain yogurt', 'seed'],
            ['Soda', ['additives', 'high sugar', 'plastic packaging'], 'Sparkling water', 'sample'],
            ['Energy drink', ['additives', 'high sugar', 'plastic packaging'], 'Water or coffee', 'seed'],
            ['Frozen pizza', ['ultra-processed', 'additives', 'plastic packaging'], 'Homemade pizza', 'seed'],
            ['Chips', ['ultra-processed', 'additives', 'plastic packaging'], 'Nuts or popcorn', 'sample'],
            ['Bread', ['ultra-processed', 'additives'], 'Sourdough or whole grain', 'sample'],
            ['Deli meat', ['ultra-processed', 'additives', 'plastic packaging'], 'Cooked chicken', 'seed'],
            ['Microwave meal', ['ultra-processed', 'additives', 'plastic packaging'], 'Leftovers', 'seed'],
            ['Plastic water bottle', ['plastic packaging', 'plastic exposure'], 'Glass bottle', 'sample'],
            ['Canned soup', ['additives', 'ultra-processed', 'plastic packaging'], 'Homemade soup', 'seed'],
            ['Ice cream', ['ultra-processed', 'additives', 'high sugar'], 'Frozen fruit', 'seed'],
            ['Protein bar', ['ultra-processed', 'additives', 'plastic packaging'], 'Nuts', 'seed'],
            ['Instant noodles', ['ultra-processed', 'additives', 'plastic packaging'], 'Dried pasta plus vegetables', 'seed'],
            ['Plastic food container', ['plastic packaging', 'plastic exposure'], 'Glass container', 'seed'],
        ];

        $ruleValues = DB::table('ft_rules')->pluck('score_value', 'flag_name');

        foreach ($items as [$name, $flags, $swap, $source]) {
            $score = 0;
            foreach ($flags as $flag) {
                $score += (int) ($ruleValues[$flag] ?? 0);
            }

            DB::table('ft_items')->insert([
                'name' => $name,
                'flags_json' => json_encode($flags),
                'score' => $score,
                'concern_text' => self::bandLabel($score).' — common concern, not a diagnosis',
                'safer_swap' => $swap,
                'source_type' => $source,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * PRD score bands: 0-1 low concern, 2-3 watch, 4+ swap now.
     */
    private static function bandLabel(int $score): string
    {
        return match (true) {
            $score >= 4 => 'Swap now',
            $score >= 2 => 'Watch',
            default => 'Low concern',
        };
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ft_items');
        Schema::dropIfExists('ft_keyword_rules');
        Schema::dropIfExists('ft_rules');
    }
};
