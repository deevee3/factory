<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_a_visitor_can_read_the_landing_page_but_not_the_app_pages(): void
    {
        $this->get('/')->assertOk();

        foreach (['/dashboard', '/trips/create', '/recommendations', '/gear-issues', '/market-prices', '/logbook', '/reviews', '/export', '/billing', '/settings'] as $path) {
            $response = $this->get($path);

            // Guests are sent to sign-in; they never see another fisherman's data.
            $response->assertRedirect('/login');
        }
    }

    public function test_a_signed_in_fisherman_reaches_the_dashboard_and_the_sign_in_page_offers_albert_pass(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_albert_pass']);

        $this->get('/login')->assertOk()->assertSee('Albert Pass');

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Top 3 recommendations');
        $response->assertSee($user->email);
    }

    public function test_sign_in_starts_the_shared_albert_pass_workos_authorization_url(): void
    {
        // The SDK builds the AuthKit authorize URL from WORKOS_CLIENT_ID and
        // WORKOS_REDIRECT_URL — the app registers only its own redirect under
        // the shared Albert Pass application.
        $response = $this->get('/auth/start');

        $response->assertRedirect();

        $location = $response->headers->get('Location');

        $this->assertStringContainsString('workos.com', $location);
        $this->assertStringContainsString('client_id=client_01JTESTSHAREDALBERTPASS', $location);
        $this->assertStringContainsString('provider=authkit', $location);
        $this->assertStringContainsString(rawurlencode('http://localhost:8000/authenticate'), $location);
    }

    public function test_sign_in_fails_clearly_when_the_shared_workos_application_is_not_configured(): void
    {
        config(['workos.client_id' => 'replace_with_shared_albert_pass_client_id']);
        config(['workos.api_key' => '']);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'Sign-in is not set up yet. Copy .env.example to .env and set WORKOS_CLIENT_ID (client_...) and WORKOS_API_KEY from the shared Albert Pass WorkOS application, then sign in again.');
    }

    public function test_a_callback_without_a_workos_code_reports_the_problem_instead_of_signing_in(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'Sign-in was not completed. Please try again.');
        $this->assertSame(0, User::count());
    }

    public function test_signing_out_ends_the_session(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_signout']);

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_a_new_profile_gets_the_default_harbor_lobster_co_op_season(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_new']);

        $profile = $user->profile;

        $this->assertInstanceOf(Profile::class, $profile);
        $this->assertSame('Harbor Lobster Co-op', $profile->co_op_name);
        $this->assertSame('free', $profile->plan_status);
        // No season dates yet: the logbook defaults to the current calendar year.
        $this->assertSame(now()->year, $profile->seasonStart()->year);
    }
}
