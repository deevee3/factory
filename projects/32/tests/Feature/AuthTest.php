<?php

namespace Tests\Feature;

use App\Models\PlanState;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Feature\Concerns\SignalTeardownUser;

class AuthTest extends TestCase
{
    use SignalTeardownUser;

    public function test_sign_in_redirects_to_the_shared_albert_pass_workos_application(): void
    {
        $response = $this->get('/auth/start');

        $response->assertRedirect();
        $location = $response->headers->get('Location');

        $this->assertStringStartsWith('https://api.workos.com/user_management/authorize', $location);
        $this->assertStringContainsString('client_01JTESTSHAREDALBERTPASS', $location);
        $this->assertStringContainsString(rawurlencode('http://localhost:8000/authenticate'), $location);
    }

    public function test_sign_in_is_blocked_with_a_concrete_message_when_the_client_id_is_a_placeholder(): void
    {
        config(['workos.client_id' => 'replace_with_shared_albert_pass_client_id']);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $this->assertStringContainsString('WORKOS_CLIENT_ID', session('error'));
    }

    public function test_the_callback_never_calls_workos_when_the_keys_are_placeholders(): void
    {
        config(['workos.api_key' => 'replace_with_shared_albert_pass_api_key']);

        $response = $this->get('/authenticate?code=fake-code');

        $response->assertRedirect('/login');
        $this->assertStringContainsString('WorkOS sign-in is not configured', session('error'));
    }

    public function test_the_callback_without_a_code_returns_to_login_with_an_error(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $this->assertStringContainsString('WorkOS sign-in failed', session('error'));
        $this->assertStringContainsString('no code', session('error'));
    }

    public function test_a_signed_in_user_can_sign_out(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user);

        $response = $this->post('/logout');

        $response->assertRedirect('/');
        $this->assertNull(\Illuminate\Support\Facades\Auth::user());
    }

    public function test_a_local_test_user_appears_in_the_app_and_owns_its_data(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user);

        $response = $this->get('/settings');

        $response->assertOk();
        $response->assertSee($user->email);
        $response->assertSee('Free');
    }

    public function test_a_brand_new_account_reads_as_free_on_its_first_dashboard_load(): void
    {
        // No app32_plan_states row exists yet, so the dashboard must show the
        // Free default instead of an empty plan badge.
        $user = User::create([
            'workos_id' => 'user_brand_new',
            'email' => 'new@example.com',
            'name' => 'Brand New',
        ]);

        $this->actingAs($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Free (free)');
        $this->assertSame('Free', $user->plan()->plan);
        $this->assertFalse($user->isPaid());
    }

    public function test_a_local_test_account_is_provisioned_for_testing(): void
    {
        // The PRD's test path is "sign in with the local test account". WorkOS
        // is the only real sign-in, so the suite provisions that account and
        // drives the app with it.
        $user = User::create([
            'workos_id' => 'user_local_test_account',
            'email' => 'test@example.com',
            'name' => 'Test Account',
        ]);

        PlanState::create([
            'user_id' => $user->id,
            'plan' => 'Pilot',
            'status' => 'active',
            'stripe_subscription_id' => 'sub_test_pilot',
        ]);

        $this->actingAs($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee('test@example.com');
        $response->assertSee('Pilot');
    }
}
