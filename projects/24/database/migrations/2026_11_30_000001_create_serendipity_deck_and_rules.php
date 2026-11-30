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
     * The deck and the draw rules: the 20 seed cards, the keyword boost map,
     * and the category scoring table. All three ship as rows in the shared
     * database on day one, so `php artisan migrate` alone gives the app a
     * working deck — the draw engine reads these tables, it never hard-codes
     * a card or a weight.
     */
    public function up(): void
    {
        Schema::create('serendipity_items', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('title');
            $table->text('description');
            $table->text('why_unexpected');
            $table->boolean('active')->default(true);
            // Null for the base deck; set for cards that belong to a
            // weekly card set (a Pilot-plan feature).
            $table->unsignedBigInteger('weekly_set_id')->nullable();
            $table->timestamps();

            $table->index(['category', 'active']);
        });

        Schema::create('serendipity_keywords', function (Blueprint $table) {
            $table->id();
            $table->string('keyword');
            $table->string('category');
            $table->integer('boost');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('serendipity_category_weights', function (Blueprint $table) {
            $table->id();
            $table->string('category')->unique();
            $table->integer('base_weight');
            $table->integer('saved_weight');
            $table->integer('interesting_weight');
            $table->integer('not_for_me_weight');
            $table->timestamp('updated_at')->useCurrent();
        });

        // --- Day-one seed: the 20-card deck (PRD "Seed deck") ---
        $deck = [
            ['Tools', 'One-page project note tool', 'A tool for turning scattered ideas into one-page plans', 'Unexpected because it is not a full productivity suite'],
            ['Tools', 'Client-offer calculator', 'A simple calculator for pricing a new consulting offer', 'Unexpected because it connects discovery to revenue'],
            ['Tools', 'Local bookmark organizer', 'A tool for grouping saved links by project instead of topic', 'Unexpected because it reduces feed noise'],
            ['Tools', 'Prompt-to-outline helper', 'A tool that turns a vague idea into a short outline', 'Unexpected because it helps users start without a plan'],
            ['Articles', 'Why niche communities outperform broad feeds', 'An article about small communities producing better discovery', 'Unexpected because it challenges mainstream feed logic'],
            ['Articles', 'The hidden value of side projects', 'An article about low-stakes experiments that become offers', 'Unexpected because it reframes hobby work as strategy'],
            ['Articles', 'How consultants find new clients without ads', 'An article about referral loops and niche positioning', 'Unexpected because it connects discovery to client acquisition'],
            ['Articles', 'Why people miss useful tools', 'An article about search behavior and missed opportunities', 'Unexpected because it explains the problem the app solves'],
            ['Products', 'Analog planner for consultants', 'A physical planner for weekly client discovery', 'Unexpected because it is not digital'],
            ['Products', 'Micro-consulting offer kit', 'A product for packaging a small consulting service', 'Unexpected because it turns discovery into a sellable offer'],
            ['Products', 'Niche newsletter template', 'A template for a small audience-focused newsletter', 'Unexpected because it is a discovery channel, not just content'],
            ['Products', 'Community event checklist', 'A checklist for running a small local meetup', 'Unexpected because it turns online discovery into offline action'],
            ['Topics', 'Micro-consulting offers', 'A topic about selling small, specific services', 'Unexpected because it is narrower than general consulting'],
            ['Topics', 'Local business discovery', 'A topic about finding nearby opportunities', 'Unexpected because it is not a broad online search topic'],
            ['Topics', 'Side-project monetization', 'A topic about turning experiments into paid work', 'Unexpected because it connects curiosity to revenue'],
            ['Topics', 'Audience-first content', 'A topic about creating content for a specific person', 'Unexpected because it opposes mass-feed thinking'],
            ['Communities', 'Indie tool builders', 'A community for people building small software tools', 'Unexpected because it is niche and practical'],
            ['Communities', 'Local consultant meetups', 'A community for consultants in one city', 'Unexpected because it is local, not algorithmic'],
            ['Communities', 'Newsletter writers', 'A community for people writing small niche newsletters', 'Unexpected because it supports discovery through writing'],
            ['Communities', 'Side-project founders', 'A community for people testing small products', 'Unexpected because it is low-stakes but useful'],
        ];

        foreach ($deck as [$category, $title, $description, $whyUnexpected]) {
            DB::table('serendipity_items')->insert([
                'category' => $category,
                'title' => $title,
                'description' => $description,
                'why_unexpected' => $whyUnexpected,
                'active' => true,
                'weekly_set_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // --- Day-one seed: the keyword map (PRD "Keyword map") ---
        $keywords = [
            ['tool', 'Tools', 3],
            ['article', 'Articles', 3],
            ['product', 'Products', 3],
            ['topic', 'Topics', 3],
            ['community', 'Communities', 3],
            ['lost', 'Topics', 2],
            ['stuck', 'Topics', 2],
            ['new', 'Tools', 2],
            ['money', 'Products', 2],
            ['people', 'Communities', 2],
        ];

        foreach ($keywords as [$keyword, $category, $boost]) {
            DB::table('serendipity_keywords')->insert([
                'keyword' => $keyword,
                'category' => $category,
                'boost' => $boost,
                'created_at' => now(),
            ]);
        }

        // --- Day-one seed: the scoring table (PRD "Scoring table") ---
        foreach (['Tools', 'Articles', 'Products', 'Topics', 'Communities'] as $category) {
            DB::table('serendipity_category_weights')->insert([
                'category' => $category,
                'base_weight' => 10,
                'saved_weight' => 5,
                'interesting_weight' => 7,
                'not_for_me_weight' => 3,
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('serendipity_category_weights');
        Schema::dropIfExists('serendipity_keywords');
        Schema::dropIfExists('serendipity_items');
    }
};
