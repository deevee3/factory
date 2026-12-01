<?php

namespace Tests\Unit;

use App\Models\RankRule;
use App\Models\Tool;
use Tests\TestCase;

class ToolTest extends TestCase
{
    public function test_the_total_score_is_computed_from_the_three_scores_on_save(): void
    {
        $tool = Tool::create([
            'name' => 'Rate benchmark lookup',
            'intent_score' => 3,
            'conversion_score' => 2,
            'ease_score' => 1,
        ]);

        // Ranking rule: total_score = intent + conversion + ease.
        $this->assertSame(6, (int) $tool->total_score);
    }

    public function test_editing_a_score_recomputes_the_total(): void
    {
        $tool = Tool::create([
            'name' => 'Invoice late fee calculator',
            'intent_score' => 1,
            'conversion_score' => 1,
            'ease_score' => 1,
        ]);

        $this->assertSame(3, (int) $tool->total_score);

        $tool->update(['intent_score' => 3, 'conversion_score' => 2]);

        $this->assertSame(6, (int) $tool->fresh()->total_score);
    }

    public function test_ranked_orders_tools_by_total_score_descending(): void
    {
        // The migration seeds the four PRD tools; this test needs a known set.
        Tool::truncate();

        Tool::create(['name' => 'Weak tool', 'intent_score' => 1, 'conversion_score' => 1, 'ease_score' => 1]);
        Tool::create(['name' => 'Strong tool', 'intent_score' => 3, 'conversion_score' => 3, 'ease_score' => 3]);

        $names = Tool::ranked()->pluck('name')->all();

        $this->assertSame(['Strong tool', 'Weak tool'], $names);
    }

    public function test_the_landing_page_cards_only_show_live_tools_ranked(): void
    {
        Tool::truncate();

        Tool::create([
            'name' => 'Live tool',
            'intent_score' => 1,
            'conversion_score' => 1,
            'ease_score' => 1,
            'status' => 'live',
        ]);
        Tool::create([
            'name' => 'Draft tool',
            'intent_score' => 3,
            'conversion_score' => 3,
            'ease_score' => 3,
            'status' => 'draft',
        ]);

        $cards = Tool::publicCards();

        $this->assertCount(1, $cards);
        $this->assertSame('Live tool', $cards->first()->name);
    }

    public function test_the_active_ranking_rule_is_the_one_the_registry_prints(): void
    {
        $this->assertSame(
            'total_score = intent_score + conversion_score + ease_score',
            RankRule::activeFormula(),
        );
    }
}
