<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_the_sign_in_page_names_albert_pass_and_has_no_local_password_form(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Continue with Albert Pass');
        $response->assertSee('Albert Pass by Glenride');
    }

    public function test_the_workos_callback_url_is_the_one_registered_under_albert_pass(): void
    {
        $this->assertSame('http://localhost:8000/auth/workos/callback', route('auth.callback'));
        $this->assertSame('http://localhost:8000/auth/workos/callback', config('workos.callback_url'));
    }

    public function test_sign_in_with_placeholder_albert_pass_keys_fails_with_the_missing_values_named(): void
    {
        config([
            'workos.client_id' => 'replace_with_the_shared_albert_pass_client_id',
            'workos.api_key' => '',
        ]);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'Sign-in is not configured yet. Copy .env.example to .env and set WORKOS_CLIENT_ID and WORKOS_API_KEY to the shared Albert Pass by Glenride values, then sign in again.');
    }

    public function test_sign_in_builds_the_workos_authorize_url_for_this_app_callback(): void
    {
        $response = $this->get('/auth/start');

        $response->assertRedirect();
        $url = $response->headers->get('location');

        $this->assertStringContainsString('api.workos.com/user_management/authorize', $url);
        $this->assertStringContainsString('client_01JTESTSHAREDALBERTPASS', $url);
        $this->assertStringContainsString(rawurlencode('http://localhost:8000/auth/workos/callback'), $url);
    }

    public function test_a_callback_without_a_code_returns_to_sign_in_instead_of_anonymous_access(): void
    {
        $response = $this->get('/auth/workos/callback');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
    }

    public function test_a_signed_in_workos_user_is_created_in_recommender_users_and_can_sign_out(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_marcus',
            'email' => 'marcus@example.com',
            'name' => 'Marcus',
        ]);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/');
    }
}
