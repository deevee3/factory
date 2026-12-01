<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The shared Albert Pass application: the app only supplies its own
     * redirect URL, so the authorize URL must carry the app's client id and
     * its own redirect_uri, exactly as WorkOS's /user_management/authorize
     * endpoint expects.
     */
    public function test_sign_in_builds_the_workos_authorize_url_for_this_app(): void
    {
        $response = $this->get('/auth/start');

        $response->assertRedirect();
        $location = $response->headers->get('Location');

        $this->assertStringStartsWith('https://api.workos.com/user_management/authorize?', $location);
        $this->assertStringContainsString('client_id=client_01JTESTSHAREDALBERTPASS', $location);
        $this->assertStringContainsString('redirect_uri=http%3A%2F%2Flocalhost%3A8000%2Fauthenticate', $location);
        $this->assertStringContainsString('provider=authkit', $location);
    }

    public function test_sign_in_fails_with_a_clear_message_when_workos_is_not_configured(): void
    {
        config(['workos.client_id' => 'replace_with_the_shared_albert_pass_client_id']);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $this->assertStringContainsString('WORKOS_CLIENT_ID', session('error'));
    }

    public function test_callback_without_a_code_explains_the_missing_step(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $this->assertStringContainsString('authorization code', session('error'));
    }

    /**
     * Real contract check: a bad code reaches WorkOS, WorkOS rejects it, and
     * the app shows the error instead of crashing or creating a user.
     */
    public function test_callback_with_an_invalid_code_returns_to_sign_in_with_the_workos_error(): void
    {
        $response = $this->get('/authenticate?code=definitely-not-a-valid-code');

        $response->assertRedirect('/login');
        $this->assertStringContainsString('WorkOS sign-in failed', session('error'));
    }

    public function test_sign_out_returns_to_the_landing_page(): void
    {
        $this->signIn();

        $this->post('/logout')->assertRedirect('/');
    }
}
