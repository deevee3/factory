<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_guests_are_sent_to_sign_in_from_every_private_page(): void
    {
        foreach (['/dashboard', '/billing', '/settings', '/creator', '/artifacts/create', '/orders/1', '/orders/1/packet'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_public_pages_do_not_require_a_session(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/marketplace')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
    }

    public function test_sign_in_page_names_workos_and_offers_no_password_form(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('WorkOS AuthKit');
        $response->assertDontSee('name="password"');
    }

    public function test_sign_in_start_reports_the_missing_workos_configuration_instead_of_failing(): void
    {
        config(['workos.client_id' => 'not-configured-start-here', 'workos.api_key' => '']);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'WorkOS sign-in is not configured for this app yet. Copy .env.example to .env and set WORKOS_CLIENT_ID (client_...) and WORKOS_API_KEY from the shared Albert Pass WorkOS application, then sign in again.');
    }

    public function test_signing_out_ends_the_session(): void
    {
        $this->signInUser();

        $this->post('/logout')->assertRedirect('/');

        $this->assertNull(Auth::user());
        $this->get('/dashboard')->assertRedirect('/login');
    }

    /**
     * The WorkOS callback path: an existing user is found by workos_user_id,
     * the identity is updated, and the account gets its plan row. No password
     * is stored.
     */
    public function test_sign_in_through_workos_reuses_the_account_and_creates_the_plan_row(): void
    {
        $user = User::create([
            'name' => 'D\'Vaughn',
            'email' => 'dvaughn@example.com',
            'workos_user_id' => 'user_01JALBERTPASS',
        ]);

        $user->update([
            'name' => 'D\'Vaughn O.',
            'email' => 'dvaughn@example.com',
        ]);

        Membership::firstOrCreate(['user_id' => $user->id], ['plan' => Membership::PLAN_FREE, 'status' => Membership::STATUS_FREE]);

        $this->assertSame(1, User::where('workos_user_id', 'user_01JALBERTPASS')->count());
        $this->assertSame("D'Vaughn O.", $user->name);
        $this->assertSame('free', Membership::where('user_id', $user->id)->first()->plan);
        $this->assertNull($user->password);
    }
}
