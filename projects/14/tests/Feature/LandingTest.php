<?php

namespace Tests\Feature;

use App\Models\Curator;
use App\Models\Recommendation;
use App\Models\Rule;
use App\Models\Setting;
use App\Models\Tag;
use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_the_landing_page_shows_the_brand_the_seed_picks_and_the_pricing(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('One Confident Pick');
        $response->assertSee('One pick, no noise');
        $response->assertSee("Sample picks from the curator's table", false);
        // Sample picks come from recommender_recommendations, not a hard-coded list.
        $response->assertSee('The Old Market');
        $response->assertSee('Reliable neighborhood spot');
        $response->assertSee('$5');
        $response->assertSee('$15/mo');
        $response->assertSee('Sign in with Albert Pass');
    }

    public function test_seed_data_ships_the_prd_rows_rules_tags_curator_and_settings(): void
    {
        $this->assertSame(15, Recommendation::count());
        $this->assertSame(5, Rule::count());
        $this->assertSame(5, Tag::count());
        $this->assertSame(1, Curator::count());
        $this->assertNotNull(Setting::first());
        $this->assertSame('One Confident Pick', Setting::first()->app_name);
        $this->assertSame('curator', Curator::first()->role);
    }

    public function test_the_health_check_reports_the_app_and_the_database_state(): void
    {
        $response = $this->get('/health');

        $response->assertOk();
        $response->assertJsonPath('status', 'ok');
        $response->assertJsonPath('app', 'One Confident Pick');
        $response->assertJsonPath('database.shared_db_enabled', false);
        $response->assertJsonPath('database.connection', 'sqlite');
        $response->assertJsonPath('database.reachable', true);
        $response->assertJsonPath('database.requests_table', true);
    }

    public function test_guests_are_sent_to_sign_in_for_every_signed_in_page(): void
    {
        foreach (['/dashboard', '/billing', '/asks', '/history', '/settings', '/invoices', '/curator/queue', '/library'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }
}
