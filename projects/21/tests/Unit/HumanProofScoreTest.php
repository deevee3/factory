<?php

namespace Tests\Unit;

use App\Services\HumanProofScore;
use Tests\TestCase;

class HumanProofScoreTest extends TestCase
{
    /**
     * The PRD badge rule: 6+ premium, 4-5 needs more proof, 3 or lower not
     * enough proof.
     */
    public function test_badges_follow_the_prd_thresholds(): void
    {
        $this->assertSame(HumanProofScore::BADGE_PREMIUM, HumanProofScore::badgeFor(6));
        $this->assertSame(HumanProofScore::BADGE_PREMIUM, HumanProofScore::badgeFor(10));
        $this->assertSame(HumanProofScore::BADGE_NEEDS_MORE, HumanProofScore::badgeFor(4));
        $this->assertSame(HumanProofScore::BADGE_NEEDS_MORE, HumanProofScore::badgeFor(5));
        $this->assertSame(HumanProofScore::BADGE_NOT_ENOUGH, HumanProofScore::badgeFor(3));
        $this->assertSame(HumanProofScore::BADGE_NOT_ENOUGH, HumanProofScore::badgeFor(0));
        $this->assertSame(HumanProofScore::BADGE_NOT_ENOUGH, HumanProofScore::badgeFor(-1));
    }

    public function test_the_marketplace_offers_exactly_the_three_prd_badges(): void
    {
        $this->assertSame([
            'Human-made premium',
            'Human-made, needs more proof',
            'Not enough proof',
        ], HumanProofScore::badges());
    }

    /**
     * A rule's keywords are read out of the stored rule text, so the score is
     * driven by the rows in human_artifacts_rules rather than by constants.
     */
    public function test_rule_keywords_come_from_the_stored_rule_text(): void
    {
        $rule = \App\Models\Rule::where('signal_type', 'visible_imperfection')->firstOrFail();

        $this->assertSame(['uneven', 'smudge', 'ink bleed', 'margin note'], $rule->keywords());
        $this->assertSame(2, $rule->score_delta);

        $suspicion = \App\Models\Rule::where('signal_type', 'ai_suspicion')->firstOrFail();

        $this->assertSame(['ai-generated', 'template', 'stock', 'auto'], $suspicion->keywords());
        $this->assertSame(-2, $suspicion->score_delta);
    }
}
