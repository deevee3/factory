<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_sign_in_starts_the_shared_workos_authkit_flow(): void
    {
        $response = $this->get('/auth/start');

        $response->assertRedirect();

        $location = $response->headers->get('Location');

        $this->assertStringContainsString('api.workos.com/user_management/authorize', $location);
        $this->assertStringContainsString('provider=authkit', $location);
        // One WorkOS application (Albert Pass) serves every factory app.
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

    public function test_guests_are_sent_to_sign_in_from_the_protected_pages(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/billing')->assertRedirect('/login');
        $this->get('/tasks/create')->assertRedirect('/login');
        $this->get('/agent-desk')->assertRedirect('/login');
    }

    public function test_the_public_pages_do_not_need_an_account(): void
    {
        $this->get('/')->assertOk();
        $this->get('/help')->assertOk();
        $this->get('/login')->assertOk();
    }

    public function test_signing_out_returns_to_the_landing_page_and_clears_the_session(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_signout']);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/');
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
