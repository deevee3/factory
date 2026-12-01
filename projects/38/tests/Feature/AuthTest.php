<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sign-in is WorkOS AuthKit only (Albert Pass). These tests cover the routes,
 * the guard when the shared WorkOS application is not configured yet, and the
 * account row the callback creates. No real WorkOS call is made.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        foreach (['/dashboard', '/cooldown', '/logbook', '/deposit-limits', '/weekly-review', '/billing', '/settings'] as $path) {
            $response = $this->get($path);

            $response->assertRedirect('/login');
        }
    }

    public function test_login_page_offers_albert_pass_sign_in(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Albert Pass');
        $response->assertSee('/auth/start');
    }

    public function test_start_sign_in_reports_a_clear_error_when_workos_is_not_configured(): void
    {
        // .env.example ships placeholder values; the guard catches them before
        // any WorkOS request is made, so the user gets a message instead of a
        // provider error.
        config([
            'workos.client_id' => 'replace_with_shared_albert_pass_workos_client_id',
            'workos.api_key' => 'replace_with_shared_albert_pass_workos_api_key',
        ]);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'WorkOS sign-in is not configured for this app yet. Copy .env.example to .env and set WORKOS_CLIENT_ID (client_...) and WORKOS_API_KEY from the shared Albert Pass WorkOS application, then sign in again.');
    }

    public function test_callback_without_a_code_returns_to_login(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'Sign-in was not completed. Please try again.');
    }

    public function test_sign_in_creates_one_account_per_workos_user(): void
    {
        $user = User::updateOrCreate(
            ['workos_user_id' => 'workos_marcus_001'],
            ['email' => 'someone@example.com', 'display_name' => 'Marcus Chen']
        );

        $again = User::updateOrCreate(
            ['workos_user_id' => 'workos_marcus_001'],
            ['email' => 'someone@example.com', 'display_name' => 'Marcus Chen']
        );

        $this->assertSame($user->id, $again->id);
        $this->assertSame(1, User::where('workos_user_id', 'workos_marcus_001')->count());
    }

    public function test_signed_in_user_can_sign_out(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_signout_001',
            'email' => 'signout@example.com',
            'display_name' => 'Sign Out Test',
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/');
        $this->assertNull(auth()->user());
    }
}
