<?php

namespace Tests\Unit;

use App\Models\ReflectionRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReflectionRuleTest extends TestCase

{
    use RefreshDatabase;

    public function test_the_seeded_rules_cover_zero_one_to_three_and_four_plus_distractions(): void
    {
        $this->assertSame('You stayed present.', ReflectionRule::messageFor(0));
        $this->assertSame('You noticed drift and kept going.', ReflectionRule::messageFor(1));
        $this->assertSame('You noticed drift and kept going.', ReflectionRule::messageFor(3));
        $this->assertSame('You logged drift; next session: 25 min.', ReflectionRule::messageFor(4));
        $this->assertSame('You logged drift; next session: 25 min.', ReflectionRule::messageFor(40));
    }
}
