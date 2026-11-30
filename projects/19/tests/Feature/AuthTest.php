<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Reviewer;
use App\Services\WorkOSAuth;
use Tests\Support\FakeWorkOSAuth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    protected function withFakeWorkOS(): void
    {
        config([
            'workos.client_id' => 'client_01JTESTSHAREDALBERTPASS',
            'workos.api_key' => 'sk_test_shared_albert_pass_key',
            'workos.redirect_url' => 'http://localhost:8000/authenticate',
        ]);

        $this->app->bind(WorkOSAuth::class, FakeWorkOSAuth::class);
    }

    public function test_sign_in_starts_the_shared_workos_authkit_flow_with_this_app_redirect(): void
    {
        config([
            'workos.client_id' => 'client_01JTESTSHAREDALBERTPASS',
            'workos.api_key' => 'sk_test_shared_albert_pass_key',
            'workos.redirect_url' => 'http://localhost:8000/authenticate',
        ]);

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
        $this->assertStringContainsString('WORKOS_CLIENT_ID', session('error'));
    }

    public function test_sign_in_is_refused_when_the_redirect_url_is_not_registered(): void
    {
        config([
            'workos.client_id' => 'client_01JTESTSHAREDALBERTPASS',
            'workos.api_key' => 'sk_test_shared_albert_pass_key',
            'workos.redirect_url' => '',
        ]);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $this->assertStringContainsString('WORKOS_REDIRECT_URL', session('error'));
    }

    public function test_a_callback_without_a_code_goes_back_to_sign_in(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
    }

    public function test_a_workos_callback_creates_the_local_user_and_opens_the_review_app(): void
    {
        $this->withFakeWorkOS();

        $response = $this->get('/authenticate?code=lena');

        $response->assertRedirect('/dashboard');

        $user = User::where('workos_id', 'user_workos_lena')->first();
        $this->assertNotNull($user);
        $this->assertSame('Lena Signer', $user->name);
        $this->assertSame('user_workos_lena@example.com', $user->email);
        $this->assertNotNull($user->profile);
        $this->assertSame('free', $user->role());
    }

    public function test_a_second_callback_for_the_same_workos_user_reuses_the_row(): void
    {
        $this->withFakeWorkOS();

        $existing = User::factory()->create([
            'workos_id' => 'user_workos_lena',
            'name' => 'Lena Ortiz',
            'email' => 'lena.ortiz@example.com',
        ]);

        $this->get('/authenticate?code=lena');

        $this->assertSame(1, User::where('workos_id', 'user_workos_lena')->count());
        $this->assertSame('Lena Signer', $existing->refresh()->name);
        $this->assertNotNull($existing->profile);
    }

    public function test_a_callback_for_a_reviewer_lands_in_the_review_queue(): void
    {
        $this->withFakeWorkOS();

        $user = User::factory()->create(['workos_id' => 'user_workos_reviewer']);
        Reviewer::create([
            'user_id' => $user->id,
            'name' => 'Noam Bright',
            'role' => 'Operations Reviewer',
            'email' => 'noam@example.com',
            'active' => true,
        ]);

        $this->get('/authenticate?code=reviewer')->assertRedirect('/queue');
    }

    public function test_a_rejected_workos_code_sends_the_user_back_to_sign_in_with_the_reason(): void
    {
        $this->withFakeWorkOS();

        $response = $this->get('/authenticate?code=reject');

        $response->assertRedirect('/login');
        $this->assertStringContainsString('WorkOS could not verify this sign-in', session('error'));
        $this->assertSame(0, User::where('workos_id', 'user_workos_reject')->count());
    }

    public function test_signing_out_clears_the_session(): void
    {
        $user = User::factory()->create(['workos_id' => 'user_workos_signout']);

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->get('/dashboard')->assertRedirect('/login');
    }
}
