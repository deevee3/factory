<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_starts_the_shared_albert_pass_workos_flow(): void
    {
        $response = $this->get('/auth/start');

        $response->assertRedirect();

        $location = $response->headers->get('Location');

        $this->assertStringContainsString('api.workos.com/user_management/authorize', $location);
        $this->assertStringContainsString('client_id=client_01JTESTSHAREDALBERTPASS', $location);
        $this->assertStringContainsString('provider=authkit', $location);
        $this->assertStringContainsString('http%3A%2F%2Flocalhost%3A8000%2Fauthenticate', $location);
    }

    public function test_sign_in_explains_missing_workos_configuration_instead_of_failing(): void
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

    public function test_a_callback_without_a_code_returns_to_sign_in(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
    }

    public function test_signing_out_clears_the_session_and_keeps_app_data(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'user_afterthought_signout']);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertSame(1, User::where('id', $user->id)->count());
    }
}
