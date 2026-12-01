<?php

namespace Tests\Unit;

use App\Models\Item;
use App\Models\Rule;
use App\Services\RuleEngine;
use Tests\TestCase;

class RuleEngineTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    private RuleEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->engine = new RuleEngine();
    }

    public function test_the_prd_ships_five_plus_one_rules_each_worth_one_point(): void
    {
        foreach (Rule::ordered() as $rule) {
            $this->assertSame(1, (int) $rule->score_value, "Rule {$rule->flag_name} must be +1");
        }

        $this->assertSame(6, Rule::count());
    }

    public function test_keyword_rules_map_everyday_words_to_flags(): void
    {
        $flags = $this->engine->flagsForText('breakfast cereal');
        $this->assertContains('ultra-processed', $flags);

        $flags = $this->engine->flagsForText('chips');
        $this->assertContains('ultra-processed', $flags);

        $flags = $this->engine->flagsForText('diet soda with artificial sweetener');
        $this->assertContains('high sugar', $flags);
        $this->assertContains('additives', $flags);

        $flags = $this->engine->flagsForText('frozen lasagna in a plastic container');
        $this->assertContains('plastic packaging', $flags);
        $this->assertContains('plastic exposure', $flags);
        $this->assertContains('ultra-processed', $flags);

        $this->assertSame([], $this->engine->flagsForText(''));
        $this->assertSame([], $this->engine->flagsForText('plain spinach'));
    }

    public function test_a_flag_is_counted_once_even_when_two_keywords_match(): void
    {
        // "plastic bottle" matches two plastic keywords, but plastic packaging
        // is one flag worth one point.
        $score = $this->engine->scoreFor($this->engine->flagsForText('plastic bottle'));

        $this->assertSame(2, $score, 'plastic packaging + plastic exposure = 2');
    }

    public function test_score_bands_follow_the_prd(): void
    {
        $this->assertSame('low', $this->engine->band(0));
        $this->assertSame('low', $this->engine->band(1));
        $this->assertSame('watch', $this->engine->band(2));
        $this->assertSame('watch', $this->engine->band(3));
        $this->assertSame('swap', $this->engine->band(4));
        $this->assertSame('swap', $this->engine->band(6));

        $this->assertSame('Watch — common concern, not a diagnosis', $this->engine->concern(3));
    }

    public function test_every_seed_item_stored_score_equals_the_rule_engine_score(): void
    {
        foreach (Item::all() as $item) {
            $this->assertSame(
                $item->score,
                $this->engine->scoreFor($item->flags()),
                "Seed item {$item->name} score must come from the rule table"
            );
        }
    }

    public function test_analyzing_a_stored_item_uses_its_flags_and_its_swap(): void
    {
        $item = Item::where('name', 'Breakfast cereal')->first();

        $analysis = $this->engine->analyze($item->name, $item);

        $this->assertSame(3, $analysis['score']);
        $this->assertSame('watch', $analysis['band']);
        $this->assertSame('Oats or eggs', $analysis['safer_swap']);
        $this->assertContains('high sugar', $analysis['flags']);
    }

    public function test_analyzing_new_text_produces_a_prd_style_concern_and_a_swap(): void
    {
        $analysis = $this->engine->analyze('frozen pizza');

        $this->assertSame('Swap one flagged item for its whole-food version', $analysis['safer_swap']);
        $this->assertStringContainsString('not a diagnosis', $analysis['concern_text']);
    }
}
