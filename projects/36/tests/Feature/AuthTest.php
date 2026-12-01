<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\PlanAccess;
use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_guests_are_sent_to_the_sign_in_page_from_every_protected_page(): void
    {
        foreach (['/dashboard', '/billing', '/assessments/new', '/plan', '/checklist', '/reviews', '/check-ins', '/settings', '/admin/review-queue'] as $path) {
            $response = $this->get($path);

            $response->assertRedirect('/login');
        }
    }

    public function test_the_landing_page_is_public_and_shows_the_sample_plans(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Second Act Engine');
        $response->assertSee('Sign in');
        $response->assertSee('Sample plan (no sign-in needed)');
        $this->assertGreaterThan(0, count(Assessment::samples()));
    }

    public function test_sign_in_builds_the_shared_albert_pass_workos_url_with_this_app_callback(): void
    {
        $response = $this->get('/auth/start');

        $response->assertRedirect();

        $location = $response->headers->get('Location');

        $this->assertStringContainsString('workos.com/user_management/authorize', $location);
        $this->assertStringContainsString('client_id=client_01JTESTSHAREDALBERTPASS', $location);
        $this->assertStringContainsString(
            rawurlencode('http://localhost:8000/auth/callback/second-act'),
            $location
        );
        $this->assertStringContainsString('provider=authkit', $location);
    }

    public function test_sign_in_explains_the_fix_when_workos_credentials_are_placeholders(): void
    {
        config(['workos.client_id' => 'client_your_shared_albert_pass_id']);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');

        $this->assertStringContainsString('WorkOS sign-in is not configured', session('error'));
        $this->assertStringContainsString('/auth/callback/second-act', session('error'));
    }

    public function test_a_callback_without_a_code_returns_to_sign_in_instead_of_crashing(): void
    {
        $response = $this->get('/auth/callback/second-act');

        $response->assertRedirect('/login');
        $this->assertStringContainsString('Sign-in was not completed', session('error'));
    }

    public function test_logging_out_returns_to_the_landing_page(): void
    {
        $user = User::create(['name' => 'Marta', 'email' => 'marta@example.com', 'workos_id' => 'workos_marta']);

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
    }

    public function test_the_settings_page_reports_the_plan_access_and_the_database_in_use(): void
    {
        $user = User::create(['name' => 'Marta', 'email' => 'marta@example.com', 'workos_id' => 'workos_marta']);
        PlanAccess::grant($user->id, 'full_plan');

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
        $response->assertSee('marta@example.com');
        $response->assertSee('Full Plan');
        $response->assertSee('active');
        $response->assertSee('SHARED_DB_ENABLED is false');
        $response->assertSee('second_act_');
    }

    public function test_the_name_on_the_account_can_be_updated(): void
    {
        $user = User::create(['name' => 'Old Name', 'email' => 'marta@example.com', 'workos_id' => 'workos_marta']);

        $this->actingAs($user)->post('/settings', ['name' => 'Marta Reyes'])->assertRedirect('/settings');

        $this->assertSame('Marta Reyes', $user->fresh()->name);
    }
}
