<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_starts_the_shared_workos_authkit_flow(): void
    {
        $response = $this->get('/auth/start');

        $response->assertRedirect();

        $location = $response->headers->get('Location');

        $this->assertStringContainsString('api.workos.com/user_management/authorize', $location);
        $this->assertStringContainsString('provider=authkit', $location);
        $this->assertStringContainsString('client_id=client_01JTESTSHAREDALBERTPASS', $location);
        $this->assertStringContainsString('http%3A%2F%2Flocalhost%3A8000%2Fauthenticate', $location);
    }

    public function test_sign_in_reports_a_clear_error_when_workos_is_not_configured(): void
    {
        config([
            'workos.client_id' => 'replace_with_the_shared_albert_pass_client_id',
            'workos.api_key' => '',
        ]);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('WORKOS_CLIENT_ID', session('error'));
    }

    public function test_a_callback_without_a_code_goes_back_to_sign_in(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
    }

    public function test_a_failed_workos_code_exchange_goes_back_to_sign_in_instead_of_crashing(): void
    {
        // Point the WorkOS client at an unreachable local endpoint, so the code
        // exchange fails without calling the real API.
        \WorkOS\WorkOS::setApiBaseUrl('http://127.0.0.1:9/');

        try {
            $response = $this->get('/authenticate?code=expired-code');
        } finally {
            \WorkOS\WorkOS::setApiBaseUrl('https://api.workos.com/');
        }

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('WorkOS sign-in failed', session('error'));
        $this->assertStringContainsString('WORKOS_CLIENT_ID', session('error'));
    }

    public function test_signing_out_returns_to_the_landing_page_and_clears_the_session(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_signout']);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_the_first_signed_in_visit_creates_the_team_with_the_default_rules_and_card(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_first_visit']);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('AGENT-001');
        $response->assertSee('Quick spend request');

        $team = Team::forUser($user);

        $this->assertSame($user->id, $team->user_id);
        $this->assertSame('free', $team->plan);

        $card = $team->cards()->first();
        $this->assertSame('AGENT-001', $card->card_id);
        $this->assertSame(500.0, $card->remaining_budget);

        $this->assertSame(6, $team->rules()->count());
        $this->assertSame(11, $team->keywords()->count());
        $this->assertSame(12, $team->merchantCategories()->count());
    }
}
