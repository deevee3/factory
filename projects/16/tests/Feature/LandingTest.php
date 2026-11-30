<?php

namespace Tests\Feature;

use App\Models\Rule;
use App\Models\Trip;
use App\Models\User;
use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_the_landing_page_shows_the_brand_the_problem_the_price_and_the_sign_in(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Dock Decision');
        $response->assertSee('One clear call before you leave the dock.');
        $response->assertSee('The problem');
        $response->assertSee('500 independent lobster fishermen');
        $response->assertSee('$5/mo');
        $response->assertSee('$49/season');
        $response->assertSee('Sign in with Albert Pass');
        $response->assertSee('Harbor Lobster Co-op');
        // Dock Decision branding from config/theme.php is applied to the page.
        $response->assertSee('#1F3A4D');
        $response->assertSee('Space Grotesk');
        $response->assertSee('/images/logo.svg');
    }

    public function test_the_landing_page_shows_a_sample_recommendation_without_login(): void
    {
        $response = $this->get('/');

        $response->assertSee('Sample recommendation from the seeded season');
        // The engine ran on the seeded sample trips; the landing page shows
        // its output, not hard-coded text.
        $response->assertSee('Return to same location and sell today');
        $response->assertSee('Fix trap before next trip; delay sale');
        $response->assertSee('$120');
        $response->assertSee('$150');
    }

    public function test_the_prd_rules_and_sample_trips_ship_on_day_one(): void
    {
        $this->assertSame(6, Rule::count());
        $this->assertSame(3, Trip::sampleTrips()->count());

        $this->assertSame(120, Rule::orderBy('priority')->first()->estimated_savings);
    }

    public function test_the_public_sample_only_shows_the_seed_sample_trips_not_a_private_trip(): void
    {
        $user = User::factory()->create(['workos_id' => 'private_fisherman']);

        Trip::create([
            'user_id' => $user->id,
            'trip_date' => '2026-07-01',
            'location' => 'Private haul',
            'weather' => 'clear',
            'catch_count' => 40,
            'market_price' => 20,
        ]);

        $this->assertSame(3, Trip::sampleTrips()->count());
        $this->assertFalse(Trip::sampleTrips()->pluck('location')->contains('Private haul'));
    }
}
