<?php

namespace Tests\Unit;

use App\Models\AskRequest;
use App\Models\Recommendation;
use App\Models\Rule;
use App\Services\RecommendationMatcher;
use Tests\TestCase;

class RecommendationMatcherTest extends TestCase
{
    private function ask(array $attributes): AskRequest
    {
        return new AskRequest($attributes + ['time_available' => '1–2 hours']);
    }

    private function match(array $attributes): ?string
    {
        $pick = (new RecommendationMatcher())->match($this->ask($attributes));

        return $pick?->pick_name;
    }

    public function test_an_exact_row_in_the_curator_table_wins(): void
    {
        $this->assertSame('The Old Market', $this->match([
            'city' => 'Cincinnati',
            'occasion' => 'Dinner',
            'budget_band' => '$25–50',
            'vibe' => 'Casual',
            'dietary_need' => 'None',
        ]));

        $this->assertSame('The Rookery', $this->match([
            'city' => 'Cincinnati',
            'occasion' => 'Date night',
            'budget_band' => '$50–80',
            'vibe' => 'Romantic',
            'dietary_need' => 'None',
        ]));
    }

    public function test_an_unknown_city_has_no_match_and_no_invention(): void
    {
        $this->assertNull($this->match([
            'city' => 'Tokyo',
            'occasion' => 'Dinner',
            'budget_band' => '$25–50',
            'vibe' => 'Casual',
            'dietary_need' => 'None',
        ]));
    }

    public function test_the_fallback_relaxes_dietary_need_first_and_keeps_city_occasion_and_budget(): void
    {
        // No row has "Gluten-free" in Cincinnati / Dinner / $50–80 / Romantic.
        $this->assertSame('The Rookery', $this->match([
            'city' => 'Cincinnati',
            'occasion' => 'Dinner',
            'budget_band' => '$50–80',
            'vibe' => 'Romantic',
            'dietary_need' => 'Gluten-free',
        ]));
    }

    public function test_the_fallback_relaxes_vibe_before_budget_band(): void
    {
        // No row has vibe "Chill" at $50–80, so the vibe is dropped and the
        // $50–80 / Romantic row survives.
        $this->assertSame('The Rookery', $this->match([
            'city' => 'Cincinnati',
            'occasion' => 'Dinner',
            'budget_band' => '$50–80',
            'vibe' => 'Chill',
            'dietary_need' => 'None',
        ]));
    }

    public function test_budget_band_is_relaxed_last_so_city_and_occasion_stay_standing(): void
    {
        // Nothing in Cincinnati / Dinner sits at $100–200, so the budget band
        // is dropped and the first city+occasion row is the fallback.
        $this->assertSame('The Old Market', $this->match([
            'city' => 'Cincinnati',
            'occasion' => 'Dinner',
            'budget_band' => '$100–200',
            'vibe' => 'Romantic',
            'dietary_need' => 'None',
        ]));
    }

    public function test_the_rules_table_drives_the_fallback_order(): void
    {
        // If the curator re-ranks budget_band as the first thing to relax, the
        // same ask lands on a different row. Matching reads the rules, not a
        // hard-coded order.
        Rule::where('match_field', 'budget_band')->update(['fallback_order' => 6]);

        $this->assertSame('The Rookery', $this->match([
            'city' => 'Cincinnati',
            'occasion' => 'Dinner',
            'budget_band' => '$100–200',
            'vibe' => 'Romantic',
            'dietary_need' => 'None',
        ]));
    }

    public function test_matching_reads_rows_the_curator_adds_to_the_library(): void
    {
        Recommendation::create([
            'city' => 'Cincinnati',
            'occasion' => 'Late night',
            'budget_band' => '$25–50',
            'vibe' => 'Quiet',
            'dietary_need' => 'None',
            'pick_name' => 'An added pick',
            'reason' => 'Added by the curator, matched by the same rules.',
        ]);

        $this->assertSame('An added pick', $this->match([
            'city' => 'Cincinnati',
            'occasion' => 'Late night',
            'budget_band' => '$25–50',
            'vibe' => 'Quiet',
            'dietary_need' => 'None',
        ]));
    }
}
