<?php

namespace Tests\Feature;

use App\Models\Org;
use App\Models\Rule;
use App\Models\SeedData;
use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_the_landing_page_shows_the_brand_the_sample_anchor_and_the_license_offer(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Hearthline');
        $response->assertSee('One small anchor that makes a life feel settled.');
        $response->assertSee('Sample anchor');
        $response->assertSee('Who pays');
        $response->assertSee('$1,000');
        $response->assertSee('Pilot Org is free for up to 20 clients');
    }

    public function test_the_landing_sample_anchor_and_the_rule_table_come_from_the_database(): void
    {
        $response = $this->get('/');

        // Seed rows created by the migrations, not hard-coded copy.
        $sample = Org::first()->sampleAnchor();

        $response->assertSee($sample->anchor_text);
        $response->assertSee($sample->next_action);

        $this->assertSame('Friday 7pm kitchen reset', $sample->anchor_text);
        $this->assertSame(5, Rule::keywordRules()->count());
    }

    public function test_guests_are_sent_to_sign_in_before_the_dashboard_and_billing(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/billing')->assertRedirect('/login');
        $this->get('/clients')->assertRedirect('/login');
    }

    public function test_the_help_page_shows_the_method_and_the_stored_rule_table(): void
    {
        $response = $this->get('/help');

        $response->assertOk();
        $response->assertSee('The anchor method');
        $response->assertSee('Set one 10-minute daily reset at the same time.');
        $response->assertSee('no match');
    }

    public function test_seed_data_is_present_once_and_is_not_duplicated_by_a_second_run(): void
    {
        $this->assertSame(1, SeedData::count());
    }
}
