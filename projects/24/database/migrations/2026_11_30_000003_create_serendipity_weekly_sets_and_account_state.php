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
     * Weekly card sets (the Pilot-plan content), the per-user app state,
     * the per-user category bias, and the export log. One example weekly
     * set is seeded so the Weekly Card Sets page is real on day one; the
     * factory adds further sets as rows in these two tables.
     */
    public function up(): void
    {
        Schema::create('serendipity_weekly_sets', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('week_start');
            $table->timestamp('published_at');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('serendipity_weekly_set_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weekly_set_id')->constrained('serendipity_weekly_sets')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('serendipity_items')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['weekly_set_id', 'item_id']);
        });

        Schema::create('serendipity_user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('serendipity_users')->cascadeOnDelete();
            // 'free' or 'pilot'.
            $table->string('plan')->default('free');
            // 'none', 'active', 'canceled', or 'failed'.
            $table->string('subscription_status')->default('none');
            $table->timestamp('last_draw_at')->nullable();
            $table->timestamps();
        });

        Schema::create('serendipity_user_category_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('serendipity_users')->cascadeOnDelete();
            $table->string('category');
            $table->integer('saved_count')->default(0);
            $table->integer('interesting_count')->default(0);
            $table->integer('not_for_me_count')->default(0);
            $table->timestamp('updated_at')->useCurrent();

            $table->unique(['user_id', 'category']);
        });

        Schema::create('serendipity_export_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('serendipity_users')->cascadeOnDelete();
            // 'saved_items' or 'weekly_set'.
            $table->string('export_type');
            $table->timestamp('created_at')->useCurrent();
        });

        // --- Day-one seed: one published weekly card set (Pilot plan) ---
        DB::table('serendipity_weekly_sets')->insert([
            'title' => 'Week 1: offers you can build this week',
            'week_start' => '2026-11-30',
            'published_at' => now(),
            'created_at' => now(),
        ]);

        $setId = DB::table('serendipity_weekly_sets')->value('id');

        $weeklyCards = [
            ['Tools', 'Standing-offer one-pager', 'A template that turns one repeated question into a fixed-price mini offer', 'Unexpected because the offer is hiding in a question you already answer for free'],
            ['Communities', 'Trade-show booth scan list', 'A checklist for walking a local trade show and collecting three concrete leads', 'Unexpected because discovery happens offline, not in a feed'],
            ['Topics', 'Referral swap circles', 'A topic about small groups of consultants who send each other work', 'Unexpected because it replaces advertising with a standing arrangement'],
            ['Articles', 'The two-hour pilot project', 'An article about testing an offer with a tiny, time-boxed engagement', 'Unexpected because the smallest project is the fastest test'],
            ['Products', 'Local partnership starter kit', 'A kit for setting up a referral deal with a nearby business', 'Unexpected because it turns a neighbour into a distribution channel'],
        ];

        foreach ($weeklyCards as [$category, $title, $description, $whyUnexpected]) {
            $itemId = DB::table('serendipity_items')->insertGetId([
                'category' => $category,
                'title' => $title,
                'description' => $description,
                'why_unexpected' => $whyUnexpected,
                'active' => true,
                'weekly_set_id' => $setId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('serendipity_weekly_set_items')->insert([
                'weekly_set_id' => $setId,
                'item_id' => $itemId,
                'created_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('serendipity_export_logs');
        Schema::dropIfExists('serendipity_user_category_states');
        Schema::dropIfExists('serendipity_user_settings');
        Schema::dropIfExists('serendipity_weekly_set_items');
        Schema::dropIfExists('serendipity_weekly_sets');
    }
};
