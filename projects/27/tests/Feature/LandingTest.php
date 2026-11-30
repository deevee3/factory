<?php

namespace Tests\Feature;

use App\Models\Rule;
use App\Models\Scenario;
use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_the_landing_page_carries_the_holdkeeper_brand_and_the_plans(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('HoldKeeper');
        $response->assertSee('waits on hold');
        $response->assertSee('Pay per call');
        $response->assertSee('$5');
        $response->assertSee('$19/mo');
        $response->assertSee('Sample scenarios');
    }

    public function test_the_scenario_examples_come_from_the_database_not_the_page(): void
    {
        Scenario::create([
            'name' => 'Warranty claim',
            'keywords' => 'warranty, claim',
            'hold_seconds' => 260,
            'outcome' => 'Claim filed',
            'needs_user' => null,
            'transcript_seed' => 'Dialing warranty line; On hold 4:20',
            'created_at' => now(),
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Warranty claim');
        $response->assertSee('260s');
    }

    public function test_seed_data_ships_the_prd_scenarios_and_rules_on_day_one(): void
    {
        $this->assertSame(3, Scenario::count());
        $this->assertSame(4, Rule::count());

        $gym = Scenario::where('name', 'Gym cancellation')->first();
        $this->assertSame(187, $gym->hold_seconds);
        $this->assertSame('Cancellation confirmed', $gym->outcome);

        $this->assertSame('approve_reject', Rule::where('keyword', 'offer')->first()->alert_rule);
        $this->assertSame('none', Rule::where('keyword', 'confirmed')->first()->alert_rule);
    }

    public function test_the_help_page_explains_the_real_flow(): void
    {
        $response = $this->get('/help');

        $response->assertOk();
        $response->assertSee('What the agent does');
        $response->assertSee('How payment works');
        $response->assertSee('How outcomes are delivered');
    }
}
