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
     * The curator's own tables: the recommendation table D'Vaughn edits,
     * the deterministic matching rules, taste tags, saved taste profiles,
     * curator roles, and app-level settings.
     *
     * Seed data ships here so the app is populated the moment `migrate`
     * finishes (the PRD requires day-one seed data), and matching reads
     * these rows rather than a hard-coded list.
     */
    public function up(): void
    {
        Schema::create('recommender_recommendations', function (Blueprint $table) {
            $table->id();
            $table->string('city');
            $table->string('occasion');
            $table->string('budget_band');
            $table->string('vibe');
            $table->string('dietary_need');
            $table->string('pick_name');
            $table->text('reason');
            $table->timestamps();
        });

        Schema::create('recommender_rules', function (Blueprint $table) {
            $table->id();
            $table->integer('priority');
            $table->string('match_field');
            // 0 = never given up in a fallback match, 5 = relaxed first.
            $table->integer('fallback_order');
            $table->timestamp('created_at');
        });

        Schema::create('recommender_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamp('created_at');
        });

        Schema::create('recommender_curators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('recommender_users')->cascadeOnDelete();
            $table->string('role')->default('curator'); // 'curator' grants queue access
            $table->timestamps();
        });

        Schema::create('recommender_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('recommender_users')->cascadeOnDelete();
            $table->text('taste_tags');
            $table->string('dietary_need');
            $table->string('budget_preference');
            $table->string('city');
            $table->timestamps();
        });

        Schema::create('recommender_settings', function (Blueprint $table) {
            $table->id();
            $table->string('app_name');
            $table->string('default_plan');
            $table->timestamp('created_at');
        });

        // ---- Day-one seed data (PRD "Rules and seed data") ----
        foreach ([
            ['Cincinnati', 'Dinner', '$25–50', 'Casual', 'None', 'The Old Market', 'Reliable neighborhood spot with strong comfort food and low decision noise.'],
            ['Cincinnati', 'Dinner', '$50–80', 'Romantic', 'None', 'The Rookery', 'Better for a date because it feels intentional rather than generic.'],
            ['Cincinnati', 'Dinner', '$25–50', 'Casual', 'Vegetarian', 'The Old Market', 'Has enough vegetarian-friendly options without forcing a complicated search.'],
            ['Cincinnati', 'Dinner', '$50–80', 'Romantic', 'Vegetarian', 'The Rookery', 'Vegetarian options are easier to navigate in a more curated setting.'],
            ['Cincinnati', 'Lunch', '$10–25', 'Quick', 'None', 'The Old Market', 'Fast, familiar, and good for a low-risk midday choice.'],
            ['Cincinnati', 'Lunch', '$10–25', 'Quick', 'Vegetarian', 'The Old Market', 'Vegetarian lunch options are simple and predictable.'],
            ['Cincinnati', 'Date night', '$50–80', 'Romantic', 'None', 'The Rookery', 'Best fit when the user wants one confident answer instead of browsing.'],
            ['Cincinnati', 'Date night', '$50–80', 'Romantic', 'Vegetarian', 'The Rookery', 'Works for vegetarian guests without making the recommendation feel risky.'],
            ['Cincinnati', 'Work meal', '$25–50', 'Casual', 'None', 'The Old Market', 'Good for a practical, no-drama meal with coworkers.'],
            ['Cincinnati', 'Work meal', '$25–50', 'Casual', 'Vegetarian', 'The Old Market', 'Vegetarian-friendly enough for a mixed group.'],
            ['Cincinnati', 'Weekend brunch', '$10–25', 'Casual', 'None', 'The Old Market', 'Low-risk brunch choice for a relaxed weekend plan.'],
            ['Cincinnati', 'Weekend brunch', '$10–25', 'Casual', 'Vegetarian', 'The Old Market', 'Vegetarian brunch options are easy to explain and easy to trust.'],
            ['Cincinnati', 'Gift shopping', '$20–50', 'Curated', 'None', 'Cincinnati Food & Drink gift market', 'Fits when the user wants one place to buy a thoughtful local gift.'],
            ['Cincinnati', 'Gift shopping', '$20–50', 'Curated', 'Vegetarian', 'Cincinnati Food & Drink gift market', 'Good for vegetarian-friendly gift items without needing a broad search.'],
            ['Cincinnati', 'Event', '$25–50', 'Curated', 'None', 'Cincinnati Food & Drink community event', 'Best when the user wants a local, human-vetted experience rather than a tourist trap.'],
        ] as [$city, $occasion, $band, $vibe, $dietary, $pick, $reason]) {
            DB::table('recommender_recommendations')->insert([
                'city' => $city,
                'occasion' => $occasion,
                'budget_band' => $band,
                'vibe' => $vibe,
                'dietary_need' => $dietary,
                'pick_name' => $pick,
                'reason' => $reason,
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ]);
        }

        // Exact match first, then relax in this order: dietary need, vibe,
        // budget band — leaving city and occasion standing. fallback_order 0
        // means the field is never given up in a fallback match.
        foreach ([
            ['city', 1, 0],
            ['occasion', 2, 0],
            ['budget_band', 3, 3],
            ['vibe', 4, 4],
            ['dietary_need', 5, 5],
        ] as [$field, $priority, $fallbackOrder]) {
            DB::table('recommender_rules')->insert([
                'priority' => $priority,
                'match_field' => $field,
                'fallback_order' => $fallbackOrder,
                'created_at' => now()->toDateTimeString(),
            ]);
        }

        foreach ([
            'Comfort food',
            'Date night',
            'Quick and low-risk',
            'Curated finds',
            'Vegetarian friendly',
        ] as $tag) {
            DB::table('recommender_tags')->insert([
                'name' => $tag,
                'created_at' => now()->toDateTimeString(),
            ]);
        }

        DB::table('recommender_settings')->insert([
            'app_name' => 'One Confident Pick',
            'default_plan' => 'single',
            'created_at' => now()->toDateTimeString(),
        ]);

        // D'Vaughn is the curator from day one: queue and library access.
        $curator = DB::table('recommender_users')->insertGetId([
            'workos_user_id' => 'workos_seed_dvaughn',
            'email' => 'dvaughn@example.com',
            'name' => "D'Vaughn",
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        DB::table('recommender_curators')->insert([
            'user_id' => $curator,
            'role' => 'curator',
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recommender_settings');
        Schema::dropIfExists('recommender_profiles');
        Schema::dropIfExists('recommender_curators');
        Schema::dropIfExists('recommender_tags');
        Schema::dropIfExists('recommender_rules');
        Schema::dropIfExists('recommender_recommendations');
    }
};
