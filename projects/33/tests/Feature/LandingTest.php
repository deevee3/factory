<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_the_landing_page_lists_the_ranked_tools_and_the_calculator(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Freelancer Hourly Rate Calculator');
        $response->assertSee('Freelancer project pricing template');
        $response->assertSee('Freelancer ad revenue estimator');
        $response->assertSee('Freelancer shipping cost calculator');
        $response->assertSee('$19');
        $response->assertSee('$126');
    }

    public function test_the_seeded_conversion_rule_offers_the_template_after_a_calculation(): void
    {
        $response = $this->get('/');

        // The CTA comes from toolrank_conversion_rules, not from the template file.
        $response->assertSee('Get the pricing template');
    }

    public function test_a_guest_sees_the_sign_in_and_buy_buttons(): void
    {
        $response = $this->get('/');

        $response->assertSee('Sign in');
        $response->assertSee('Buy template');
    }

    public function test_every_app_page_exists(): void
    {
        foreach (['/', '/calculator', '/login', '/auth/start', '/authenticate'] as $path) {
            $this->assertNotSame(404, $this->get($path)->status(), 'No route for '.$path);
        }
    }

    public function test_guests_are_redirected_to_sign_in_for_the_signed_in_pages(): void
    {
        foreach (['/dashboard', '/billing', '/tools', '/templates', '/review', '/settings', '/review/queue'] as $path) {
            $response = $this->get($path);

            $response->assertRedirect('/login');
        }
    }
}
