<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_sign_in_starts_through_the_shared_albert_pass_workos_flow_once_configured(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Continue with Albert Pass');
        $response->assertSee('/auth/start');
    }

    public function test_sign_in_names_the_missing_workos_configuration_instead_of_failing(): void
    {
        // WORKOS_CLIENT_ID is a placeholder in the test environment, so the
        // app must not send the user to WorkOS; it says exactly what is missing.
        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', function (string $message): bool {
            return str_contains($message, 'WORKOS_CLIENT_ID')
                && str_contains($message, 'WORKOS_API_KEY')
                && str_contains($message, '/authenticate');
        });

        $this->get('/login')->assertOk()->assertSee('Sign-in is not configured yet');
    }

    public function test_a_callback_without_a_code_returns_to_sign_in(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'Sign-in was not completed. Please try again.');
    }

    public function test_signing_out_returns_to_the_landing_page(): void
    {
        $user = \App\Models\User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/');

        $this->get('/dashboard')->assertRedirect('/login');
    }
}
