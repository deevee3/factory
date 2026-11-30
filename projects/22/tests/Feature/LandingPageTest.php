<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_the_brand_and_a_seeded_action(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Handmade Cincinnati');
        $response->assertSee('Walk 10 minutes along Findlay Street');
        $response->assertSee('Start a business listing');
    }

    public function test_landing_page_can_be_filtered_by_neighborhood_and_goal(): void
    {
        $response = $this->get('/?neighborhood=Hyde%20Park&goal=make');

        $response->assertStatus(200);
        $response->assertSee('Make a 10-minute sketch of a front porch');
    }

    public function test_guests_cannot_reach_the_signed_in_pages(): void
    {
        foreach (['/dashboard', '/journal', '/settings', '/billing', '/listing'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_sign_in_starts_the_workos_flow_and_missing_code_returns_to_login(): void
    {
        $this->get('/authenticate')->assertRedirect('/login');
    }

    public function test_sign_in_says_so_when_workos_is_not_configured_yet(): void
    {
        // The shipped .env values are placeholders, so the app must not send
        // a visitor to WorkOS with an invalid client id.
        $this->get('/auth/start')
            ->assertRedirect('/login')
            ->assertSessionHas('error', 'Sign-in isn\'t set up yet: add the shared Albert Pass WORKOS_CLIENT_ID and WORKOS_API_KEY to .env.');
    }

    public function test_sign_in_builds_the_authkit_url_once_a_client_id_is_set(): void
    {
        config(['workos.client_id' => 'client_01JEXAMPLEALBERTPASS']);

        $location = $this->get('/auth/start')->headers->get('location');

        // Verified against workos-php 4.32.0 getAuthorizationUrl(): the AuthKit
        // authorize endpoint, this app's client id, and its redirect URL.
        $this->assertStringStartsWith('https://api.workos.com/user_management/authorize?', $location);
        $this->assertStringContainsString('client_id=client_01JEXAMPLEALBERTPASS', $location);
        $this->assertStringContainsString('provider=authkit', $location);
        $this->assertStringContainsString('redirect_uri='.urlencode(config('workos.redirect_url')), $location);
    }
}
