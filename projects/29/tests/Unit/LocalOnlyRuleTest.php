<?php

namespace Tests\Unit;

use App\Models\Item;
use App\Services\LocalOnlyRule;
use Tests\TestCase;

class LocalOnlyRuleTest extends TestCase
{
    protected function rule(): LocalOnlyRule
    {
        return new LocalOnlyRule();
    }

    public function test_the_seeded_neighborhood_items_all_pass_the_rule(): void
    {
        $this->assertSame(5, Item::count());

        foreach (Item::all() as $item) {
            $this->assertTrue(
                $this->rule()->passes($item->ruleText()),
                'Seeded item "'.$item->name.'" should pass the local-only rule.'
            );
        }
    }

    public function test_an_item_that_scales_anywhere_is_excluded(): void
    {
        $this->assertFalse(
            $this->rule()->passes('Coffee subscription, nationwide delivery anywhere')
        );
    }

    public function test_an_item_with_no_cincinnati_anchor_is_excluded(): void
    {
        $this->assertFalse(
            $this->rule()->passes('A generic trend that works in any city')
        );
    }

    public function test_matched_terms_report_the_local_anchor_that_matched(): void
    {
        $matched = $this->rule()->matchedTerms('Eden Park block party on the street grid');

        $this->assertContains('eden park', $matched);
    }

    public function test_the_rule_reads_its_terms_from_the_rule_table(): void
    {
        // Adding an exclude term to the table changes what the app shows,
        // proving the rule is data-driven rather than hard-coded in a page.
        \App\Models\RuleTerm::create(['term' => 'food truck', 'rule_type' => 'exclude']);

        $this->assertFalse($this->rule()->passes('Cincinnati Reds food truck at Eden Park'));
    }
}
