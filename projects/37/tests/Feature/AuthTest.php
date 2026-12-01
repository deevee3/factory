<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/*
 * Sign-in is WorkOS AuthKit (the shared Albert Pass application): every
 * protected page sends a guest to /login, and the failure paths explain what
 * is missing instead of failing silently.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_offers_albert_pass_and_explains_configuration(): void
    {
        config(['workos.client_id' => null]);

        $page = $this->get('/login')->assertStatus(200)->getContent();

        $this->assertStringContainsString('Continue with Albert Pass', $page);
        $this->assertStringContainsString('WORKOS_CLIENT_ID', $page);
    }

    public function test_starting_sign_in_without_workos_configured_reports_the_missing_config(): void
    {
        config(['workos.client_id' => null]);

        $this->get('/auth/start')->assertRedirect('/login');
        $this->assertSame(
            'Sign-in is not configured yet. Set WORKOS_CLIENT_ID and WORKOS_API_KEY (the shared Albert Pass values) in .env.',
            session('error'),
        );
    }

    public function test_a_callback_without_a_code_reports_a_clear_failure(): void
    {
        config(['workos.client_id' => 'client_test']);
        config(['workos.api_key' => 'api_test']);

        $this->get('/authenticate')->assertRedirect('/login');
        $this->assertSame('Sign-in was not completed. Please try again.', session('error'));
    }

    public function test_workos_sign_in_url_uses_the_shared_albert_pass_client_and_this_app_redirect(): void
    {
        config(['workos.client_id' => 'client_albert_pass']);
        config(['workos.redirect_url' => 'http://localhost:8000/authenticate']);

        $url = app(\App\Services\WorkOSAuth::class)->signInUrl();

        $this->assertStringContainsString('user_management/authorize', $url);
        $this->assertStringContainsString('client_id=client_albert_pass', $url);
        $this->assertStringContainsString('provider=authkit', $url);
        $this->assertStringContainsString('redirect_uri=http%3A%2F%2Flocalhost%3A8000%2Fauthenticate', $url);
    }

    public function test_sign_out_returns_to_the_landing_page(): void
    {
        $user = \App\Models\User::create(['workos_id' => 'user_out', 'email' => 'out@example.com', 'name' => 'Out']);
        $this->actingAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_every_prd_page_has_a_route(): void
    {
        $paths = [
            '/',
            '/login',
            '/dashboard',
            '/actions',
            '/actions/{id}',
            '/actions/{id}/confirm',
            '/audit',
            '/undo-ledger/audit/export',
            '/team',
            '/webhook',
            '/settings',
            '/billing',
            '/undo-ledger/audit',
            '/undo-ledger/settings',
            '/api/undo-ledger/actions',
        ];

        $registered = array_map(fn ($route) => '/'.ltrim($route->uri(), '/'), Route::getRoutes()->getRoutes());

        foreach ($paths as $path) {
            $this->assertTrue(
                in_array($path, $registered, true),
                'Missing route: '.$path,
            );
        }

        $this->assertTrue(Route::has('audit.export'));
        $this->assertTrue(Route::has('webhook.intake'));
    }
}
