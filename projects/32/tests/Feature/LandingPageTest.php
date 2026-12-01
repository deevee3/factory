<?php

namespace Tests\Feature;

use App\Models\Rule;
use App\Models\Teardown;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_guest_sees_the_overview_with_the_sample_teardown_and_plans(): void
    {
        $this->seed();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('SignalTeardown');
        $response->assertSee('Trigger-based cold outreach');
        $response->assertSee('Shipping cost appears only after the user clicks');
        $response->assertSee('Unexpected shipping cost causes checkout abandonment');
        $response->assertSee('$49/mo per seat');
        $response->assertSee('Show shipping cost above');
        $response->assertSee('Sign in with Albert Pass');
    }

    public function test_guest_sees_the_trigger_rules(): void
    {
        $this->seed();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('broken_checkout_page');
        $response->assertSee('Checkout page contains');
    }

    public function test_the_landing_page_stands_up_without_seed_data(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('No rules yet');
    }

    public function test_protected_pages_redirect_a_guest_to_login(): void
    {
        foreach (['/dashboard', '/rules', '/targets', '/teardowns', '/outreach', '/settings', '/billing'] as $path) {
            $response = $this->get($path);

            $response->assertRedirect('/login');
        }
    }
}
