<?php

namespace Tests\Feature;

use App\Models\Rule;
use Database\Seeders\TriggerRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Feature\Concerns\SignalTeardownUser;

class RuleTest extends TestCase
{
    use SignalTeardownUser;

    public function test_the_rules_page_lists_every_stored_rule(): void
    {
        $this->seed(TriggerRuleSeeder::class);
        $this->actingAs($this->makeUser());

        $response = $this->get('/rules');

        $response->assertOk();
        $response->assertSee('broken_checkout_page');
        $response->assertSee('broken_link');
        $response->assertSee('missing_mobile_cta');
        $response->assertSee('Move the primary call to action above the fold on mobile.');
    }

    public function test_a_rule_can_be_switched_off_and_its_severity_changed(): void
    {
        $rule = Rule::create([
            'trigger_type' => 'broken_checkout_page',
            'rule_text' => 'Payment button without shipping cost',
            'keywords' => ['continue to payment'],
            'missing_signals' => ['shipping'],
            'fix' => 'Add shipping calculation before payment',
            'why_it_matters' => 'Checkout abandonment',
            'estimated_impact' => '15-30% conversion lift',
            'severity' => 8,
            'active' => true,
        ]);

        $this->actingAs($this->makeUser());

        $response = $this->put('/rules/'.$rule->id, [
            'active' => '0',
            'severity' => 4,
        ]);

        $response->assertRedirect('/rules');
        $this->assertStringContainsString('saved', session('status'));

        $rule->refresh();
        $this->assertFalse($rule->active);
        $this->assertSame(4, $rule->severity);
    }

    public function test_an_invalid_severity_is_rejected(): void
    {
        $rule = Rule::create([
            'trigger_type' => 'broken_link',
            'rule_text' => 'Primary CTA returns 404',
            'keywords' => ['order now'],
            'missing_signals' => [],
            'fix' => 'Fix the link',
            'why_it_matters' => 'Lost sales',
            'estimated_impact' => 'Lost sales',
            'severity' => 7,
            'active' => true,
        ]);

        $this->actingAs($this->makeUser());

        $response = $this->put('/rules/'.$rule->id, ['severity' => 0, 'active' => '1']);

        $response->assertSessionHas('errors');
        $rule->refresh();
        $this->assertSame(7, $rule->severity);
    }
}
