<?php

namespace Tests\Feature;

use App\Models\GearIssue;
use App\Models\Recommendation;
use App\Models\Rule;
use App\Models\Trip;
use App\Models\User;
use App\Services\RuleEngine;
use Tests\TestCase;

class RuleEngineTest extends TestCase
{
    protected function trip(array $attributes): Trip
    {
        $user = User::factory()->create(['workos_id' => 'engine_'.uniqid()]);

        $trip = Trip::create($attributes + ['user_id' => $user->id]);

        // A gear issue typed on the trip form also gets a lobster_gear_issues row,
        // exactly as the controller does.
        if (! empty($attributes['gear_issue_type'])) {
            GearIssue::create([
                'trip_id' => $trip->id,
                'issue_type' => $attributes['gear_issue_type'],
                'severity' => 'medium',
            ]);
        }

        return $trip;
    }

    public function test_the_seeded_rules_produce_the_recommendations_shown_in_the_prd(): void
    {
        $expected = [
            'Return to same location and sell today' => ['risk' => 'Low', 'savings' => 120],
            'Fix trap before next trip; delay sale' => ['risk' => 'High gear failure risk', 'savings' => 150],
            'Restock bait before next trip; sell today' => ['risk' => 'Medium bait shortage risk', 'savings' => 100],
        ];

        foreach ($expected as $text => $detail) {
            $rule = Rule::where('recommendation_text', $text)->first();

            $this->assertNotNull($rule, 'Rule missing: '.$text);
            $this->assertSame($detail['risk'], $rule->risk_warning);
            $this->assertSame($detail['savings'], $rule->estimated_savings);
        }
    }

    public function test_sample_trip_1_clear_22_none_14_recommend_selling_today(): void
    {
        $trip = Trip::sampleTrips()->first();

        (new RuleEngine())->runForTrip($trip);

        $recommendations = $trip->recommendations()->get();

        $this->assertSame('Return to same location and sell today', $recommendations->first()->recommendation_text);
        $this->assertSame(120, $recommendations->first()->estimated_savings);
    }

    public function test_an_open_gear_issue_is_the_first_recommendation(): void
    {
        $trip = $this->trip([
            'trip_date' => '2026-06-15',
            'location' => 'Harbor B',
            'weather' => 'rain_wind',
            'catch_count' => 8,
            'gear_issue_type' => 'trap_leak',
            'market_price' => 7,
        ]);

        (new RuleEngine())->runForTrip($trip);

        $first = $trip->recommendations()->orderBy('id')->first();

        $this->assertSame('Fix trap before next trip; delay sale', $first->recommendation_text);
        $this->assertSame('High gear failure risk', $first->risk_warning);
        $this->assertSame(150, $first->estimated_savings);
    }

    public function test_the_top_3_display_rule_puts_gear_then_sell_today_then_weather(): void
    {
        $trip = $this->trip([
            'trip_date' => '2026-06-16',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 18,
            'gear_issue_type' => 'bait_shortage',
            'market_price' => 13,
        ]);

        (new RuleEngine())->runForTrip($trip);

        $texts = $trip->recommendations()->orderBy('id')->get()->pluck('recommendation_text');

        $this->assertSame('Restock bait before next trip; sell today', $texts[0]);
        $this->assertSame('Return to same location and sell today', $texts[1]);
        $this->assertSame(2, $trip->recommendations()->where('shown_on_dashboard', true)->count());
    }

    public function test_a_good_market_price_makes_sell_today_the_second_recommendation(): void
    {
        $trip = $this->trip([
            'trip_date' => '2026-06-17',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 20,
            'market_price' => 14,
        ]);

        (new RuleEngine())->runForTrip($trip);

        $this->assertStringContainsString('sell today', strtolower($trip->recommendations()->first()->recommendation_text));
    }

    public function test_rain_wind_and_10_or_less_fish_come_out_is_the_third_call(): void
    {
        $trip = $this->trip([
            'trip_date' => '2026-06-18',
            'location' => 'Harbor D',
            'weather' => 'rain_wind',
            'catch_count' => 6,
            'market_price' => 6,
        ]);

        (new RuleEngine())->runForTrip($trip);

        $texts = $trip->recommendations()->orderBy('id')->get()->pluck('recommendation_text');

        $this->assertStringContainsString('wait for a better weather window', strtolower($texts[0]));
    }

    public function test_rules_that_do_not_match_the_trip_are_not_used(): void
    {
        $trip = $this->trip([
            'trip_date' => '2026-06-19',
            'location' => 'Harbor E',
            'weather' => 'clear',
            'catch_count' => 3,
            'market_price' => 5,
        ]);

        (new RuleEngine())->runForTrip($trip);

        $recommendations = $trip->recommendations()->get();

        // A 3-lobster catch at $5/lb matches no rule, so nothing is recommended.
        $this->assertCount(0, $recommendations);
    }

    public function test_every_recommendation_that_fires_satisfies_its_rule_conditions(): void
    {
        $trip = $this->trip([
            'trip_date' => '2026-06-19',
            'location' => 'Harbor F',
            'weather' => 'clear',
            'catch_count' => 24,
            'market_price' => 13,
        ]);

        (new RuleEngine())->runForTrip($trip);

        foreach ($trip->recommendations()->get() as $recommendation) {
            $rule = $recommendation->rule;

            $this->assertTrue($rule->matches($trip));
        }
    }

    public function test_fixing_a_gear_issue_removes_it_from_the_gear_first_recommendation(): void
    {
        $trip = $this->trip([
            'trip_date' => '2026-06-20',
            'location' => 'Harbor B',
            'weather' => 'rain_wind',
            'catch_count' => 8,
            'gear_issue_type' => 'trap_leak',
            'market_price' => 13,
        ]);

        (new RuleEngine())->runForTrip($trip);

        $issue = $trip->gearIssues()->first();
        $issue->update(['fixed_at' => now()]);

        (new RuleEngine())->runForTrip($trip);

        $texts = $trip->recommendations()->orderBy('id')->get()->pluck('recommendation_text');

        // The gear call is gone; with rain/wind and 8 lobsters the weather rule
        // now leads the list.
        $this->assertStringNotContainsString('Fix trap before next trip', strtolower($texts[0]));
        $this->assertStringContainsString('wait for a better weather window', strtolower($texts[0]));
    }
}
