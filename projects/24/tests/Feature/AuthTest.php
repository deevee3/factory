<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthTest extends TestCase
{
    /**
     * The sign-in button starts the shared Albert Pass WorkOS AuthKit flow.
     * The URL is built by the WorkOS SDK itself (workos-php 4.x:
     * https://api.workos.com/user_management/authorize?client_id=...
     * &response_type=code&redirect_uri=...&provider=authkit), so the test
     * asserts that real contract instead of a hand-written URL.
     */
    public function test_sign_in_starts_the_shared_albert_pass_authkit_flow(): void
    {
        $response = $this->get('/auth/start?prompt=lost+tools');

        $response->assertRedirect();

        $url = $response->headers->get('Location');

        $this->assertStringStartsWith('https://api.workos.com/user_management/authorize', $url);
        $this->assertStringContainsString('client_id=client_01JTESTSHAREDALBERTPASS', $url);
        $this->assertStringContainsString('provider=authkit', $url);
        $this->assertStringContainsString('redirect_uri=http%3A%2F%2Flocalhost%3A8000%2Fauthenticate', $url);

        // The prompt from the landing page survives the round trip to WorkOS.
        $response->assertSessionHas('prompt', 'lost tools');
    }

    public function test_sign_in_works_without_a_prompt_too(): void
    {
        $url = $this->get('/auth/start')->headers->get('Location');

        $this->assertStringStartsWith('https://api.workos.com/user_management/authorize', $url);
        $this->assertStringContainsString('client_id=client_01JTESTSHAREDALBERTPASS', $url);
    }

    /**
     * Failure path: the app was cloned but never pointed at the shared Albert
     * Pass WorkOS application. Instead of bouncing the user off WorkOS with an
     * "Invalid client ID" page, the app names the variables to set.
     */
    public function test_sign_in_names_the_missing_workos_configuration_instead_of_bouncing_the_user_off_workos(): void
    {
        config([
            'workos.client_id' => 'replace_with_the_shared_albert_pass_client_id',
            'workos.api_key' => 'replace_with_the_shared_albert_pass_api_key',
        ]);

        $response = $this->get('/auth/start?prompt=lost+tools');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');

        $this->get('/login')
            ->assertOk()
            ->assertSee('WORKOS_CLIENT_ID')
            ->assertSee('Albert Pass');
    }
}
