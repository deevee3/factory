<?php

namespace Tests\Unit;

use App\Models\Rule;
use Tests\TestCase;

class RuleTest extends TestCase
{
    public function test_the_shipped_rule_table_covers_the_five_prd_anchor_types_plus_a_default(): void
    {
        $keywords = Rule::keywordRules()->pluck('keyword')->all();

        $this->assertSame(['community', 'financial', 'place', 'routine', 'storage'], $keywords);
        $this->assertSame(1, Rule::where('is_default', true)->count());
    }

    public function test_keyword_matching_is_case_insensitive_and_trims_input(): void
    {
        $this->assertSame(
            'Set one 10-minute daily reset at the same time.',
            Rule::matching('  Routine  ')->next_action,
        );

        $this->assertSame(
            'Move one small amount to a labeled savings jar or account.',
            Rule::matching('FINANCIAL')->next_action,
        );
    }

    public function test_an_empty_or_unknown_keyword_uses_the_default_rule(): void
    {
        $default = Rule::where('is_default', true)->first();

        $this->assertSame($default->id, Rule::matching(null)->id);
        $this->assertSame($default->id, Rule::matching('')->id);
        $this->assertSame($default->id, Rule::matching('unseen keyword')->id);
    }
}
