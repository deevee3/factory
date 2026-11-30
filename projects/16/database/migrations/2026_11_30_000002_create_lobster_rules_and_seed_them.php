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
     * The rule table the PRD ships on day one. The PRD's thresholds ("20+",
     * "10 or less", "$12/lb or higher", "$8/lb or lower") are stored as an
     * explicit band: catch_min / catch_max and market_price_min /
     * market_price_max, with NULL meaning "no constraint". A gear condition
     * of 'none' means the rule only fires when the trip has no gear issue.
     */
    public function up(): void
    {
        Schema::create('lobster_rules', function (Blueprint $table) {
            $table->id(); // rule_id
            $table->string('weather_condition')->nullable(); // clear | rain_wind
            $table->integer('catch_min')->nullable();
            $table->integer('catch_max')->nullable();
            $table->string('gear_issue_condition')->nullable(); // none | trap_leak | bait_shortage | ...
            $table->decimal('market_price_min', 8, 2)->nullable();
            $table->decimal('market_price_max', 8, 2)->nullable();
            $table->text('recommendation_text');
            $table->string('risk_warning')->nullable();
            $table->integer('estimated_savings');
            $table->integer('priority')->default(1);
            $table->timestamps();
        });

        $rules = [
            [
                'weather_condition' => 'clear',
                'catch_min' => 20,
                'gear_issue_condition' => 'none',
                'market_price_min' => 12,
                'recommendation_text' => 'Return to same location and sell today',
                'risk_warning' => 'Low',
                'estimated_savings' => 120,
                'priority' => 1,
            ],
            [
                'weather_condition' => 'clear',
                'catch_min' => 15,
                'gear_issue_condition' => 'none',
                'market_price_max' => 8,
                'recommendation_text' => 'Hold catch for 24 hours if storage permits',
                'risk_warning' => 'Storage risk',
                'estimated_savings' => 80,
                'priority' => 2,
            ],
            [
                'weather_condition' => 'clear',
                'catch_max' => 10,
                'gear_issue_condition' => 'none',
                'market_price_min' => 12,
                'recommendation_text' => 'Try sample alternate location: Harbor A',
                'risk_warning' => 'Low catch risk',
                'estimated_savings' => 60,
                'priority' => 3,
            ],
            [
                'weather_condition' => 'rain_wind',
                'catch_max' => 10,
                'gear_issue_condition' => 'none',
                'market_price_max' => 8,
                'recommendation_text' => 'Do not fish; wait for a better weather window',
                'risk_warning' => 'Low catch risk',
                'estimated_savings' => 50,
                'priority' => 4,
            ],
            [
                'weather_condition' => 'rain_wind',
                'catch_min' => 15,
                'gear_issue_condition' => 'trap_leak',
                'market_price_max' => 8,
                'recommendation_text' => 'Fix trap before next trip; delay sale',
                'risk_warning' => 'High gear failure risk',
                'estimated_savings' => 150,
                'priority' => 5,
            ],
            [
                'weather_condition' => 'clear',
                'catch_min' => 15,
                'gear_issue_condition' => 'bait_shortage',
                'market_price_min' => 12,
                'recommendation_text' => 'Restock bait before next trip; sell today',
                'risk_warning' => 'Medium bait shortage risk',
                'estimated_savings' => 100,
                'priority' => 6,
            ],
        ];

        foreach ($rules as $rule) {
            DB::table('lobster_rules')->insert($rule);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lobster_rules');
    }
};
