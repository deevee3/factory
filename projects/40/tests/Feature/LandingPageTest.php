<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use CoupleFixture;
    use RefreshDatabase;

    public function test_landing_page_shows_the_product_pricing_and_sign_in(): void
    {
        $response = $this->get('/');

        $response->assertOK();
        $response->assertSee('Tether');
        $response->assertSee('Pilot — $15/mo');
        $response->assertSee('Sign in with Albert Pass');
        $response->assertSee('not therapy');
    }

    public function test_signed_out_users_are_redirected_to_sign_in(): void
    {
        foreach (['/dashboard', '/billing', '/summary/weekly', '/check-in', '/export', '/admin/reviews'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_the_app_uses_the_tether_brand_from_the_prd(): void
    {
        // The PRD names the palette; the theme config stores the hex values.
        $this->assertEquals('#F4A261', config('theme.colors.primary')); // Warm Amber
        $this->assertEquals('#22313A', config('theme.colors.text'));    // Deep Slate
        $this->assertEquals('#7A9E8E', config('theme.colors.accent'));  // Sage
        $this->assertEquals('#F7F4EF', config('theme.colors.background')); // Cream
        $this->assertStringContainsString('Fraunces', config('theme.fonts.display'));
        $this->assertStringContainsString('Inter', config('theme.fonts.sans'));
        $this->assertEquals('/images/logo.svg', config('theme.logo'));
    }
}
