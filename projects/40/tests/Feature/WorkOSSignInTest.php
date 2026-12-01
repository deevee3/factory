<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkOSSignInTest extends TestCase
{
    use CoupleFixture;
    use RefreshDatabase;

    public function test_sign_in_builds_the_shared_albert_pass_authkit_url(): void
    {
        $response = $this->get('/auth/start');

        $response->assertRedirect();

        $url = $response->headers->get('Location');

        // Verified against the WorkOS PHP SDK: authorize lives at
        // api.workos.com/user_management/authorize with provider=authkit.
        $this->assertStringContainsString('api.workos.com/user_management/authorize', $url);
        $this->assertStringContainsString('client_id='.config('workos.client_id'), $url);
        $this->assertStringContainsString('provider=authkit', $url);
        $this->assertStringContainsString(
            'redirect_uri='.urlencode(config('workos.redirect_url')),
            $url
        );
    }

    public function test_this_app_only_differs_in_its_callback_url(): void
    {
        // The WorkOS application (Albert Pass) is shared: this app never holds
        // its own WorkOS client id or API key, only its own callback URL.
        $this->assertStringContainsString('replace-with-the-shared-albert-pass', config('workos.api_key'));
        $this->assertEquals(config('services.workos.redirect_url'), config('workos.redirect_url'));
    }

    public function test_a_callback_without_a_code_reports_the_problem_and_returns_to_sign_in(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $this->assertNotNull(session('error'));
        $this->assertSame(0, User::count());
    }

    public function test_a_workos_profile_is_created_once_and_staff_emails_get_the_staff_role(): void
    {
        $controller = new AuthController();

        $user = $controller->provisionUser([
            'id' => 'workos_123',
            'email' => 'maya@example.com',
            'first_name' => 'Maya',
            'last_name' => 'Reyes',
        ]);

        $this->assertSame('maya@example.com', $user->email);
        $this->assertSame('Maya Reyes', $user->name);
        $this->assertSame('workos_123', $user->workos_id);
        $this->assertSame('user', $user->role);
        $this->assertSame('free', $user->plan);

        $again = $controller->provisionUser([
            'id' => 'workos_123',
            'email' => 'maya@example.com',
            'first_name' => 'Maya',
            'last_name' => 'Reyes',
        ]);

        $this->assertSame($user->id, $again->id);
        $this->assertSame(1, User::count());

        $staff = $controller->provisionUser([
            'id' => 'workos_staff',
            'email' => 'den-staff@example.com',
            'first_name' => 'Den',
            'last_name' => 'Staff',
        ]);

        $this->assertSame('staff', $staff->role);
    }
}
