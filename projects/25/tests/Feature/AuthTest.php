<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use App\Models\Anchor;
use App\Models\Client;
use App\Models\CompletionEvent;
use App\Models\Invite;
use App\Models\Org;
use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_sign_in_starts_the_shared_albert_pass_workos_flow_with_this_app_redirect(): void
    {
        $response = $this->get('/auth/start');

        $response->assertRedirect();

        $location = $response->headers->get('Location');

        $this->assertStringContainsString('api.workos.com/user_management/authorize', $location);
        $this->assertStringContainsString('provider=authkit', $location);
        $this->assertStringContainsString('client_id=client_01JTESTSHAREDALBERTPASS', $location);
        // This app's own redirect registered under the shared Albert Pass app.
        $this->assertStringContainsString('http%3A%2F%2Flocalhost%3A8000%2Fauthenticate', $location);
    }

    public function test_sign_in_names_the_missing_shared_workos_settings_when_they_are_placeholders(): void
    {
        config([
            'workos.client_id' => 'replace_with_the_shared_albert_pass_client_id',
            'workos.api_key' => '',
        ]);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('WORKOS_CLIENT_ID', session('error'));
        $this->assertStringContainsString('WORKOS_API_KEY', session('error'));
        $this->assertStringContainsString('Albert Pass', session('error'));
    }

    public function test_a_callback_without_a_code_returns_to_the_sign_in_page(): void
    {
        $response = $this->get('/authenticate');

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
    }

    public function test_a_workos_identity_is_mapped_to_a_local_user_with_no_password(): void
    {
        $user = (new AuthController)->linkUser('workos_first_sign_in', 'Robin@example.invalid', 'Robin Reyes');

        $this->assertSame('robin@example.invalid', $user->email);
        $this->assertSame('Robin Reyes', $user->name);
        $this->assertNull($user->password);

        $again = (new AuthController)->linkUser('workos_first_sign_in', 'Robin@example.invalid', 'Robin R.');

        $this->assertSame(1, User::where('workos_user_id', 'workos_first_sign_in')->count());
        $this->assertSame($user->id, $again->id);
    }

    public function test_the_first_account_of_the_pilot_org_becomes_its_admin(): void
    {
        $user = (new AuthController)->linkUser('workos_admin', 'admin@example.invalid', 'Org Admin');
        $user = (new AuthController)->attachInvite($user);

        $this->assertSame(Org::first()->id, $user->org_id);
        $this->assertSame('admin', $user->role);

        $second = (new AuthController)->linkUser('workos_staff', 'staff@example.invalid', 'Second Staff');
        $second = (new AuthController)->attachInvite($second);

        $this->assertSame('staff', $second->role);
    }

    public function test_accepting_an_invite_attaches_the_client_to_the_org_that_sent_it(): void
    {
        $org = Org::first();
        $client = Client::create([
            'org_id' => $org->id,
            'display_name' => 'Maya',
            'status' => 'active',
        ]);

        $invite = Invite::createFor($org, $client, 'maya@example.invalid');

        $user = (new AuthController)->linkUser('workos_maya', 'maya@example.invalid', 'Maya');
        $user = (new AuthController)->attachInvite($user);

        $this->assertSame($org->id, $user->org_id);
        $this->assertSame('client', $user->role);
        $this->assertSame($user->id, $client->fresh()->user_id);
        $this->assertSame('accepted', $invite->fresh()->status);
    }

    public function test_an_expired_invite_link_reports_the_expiry_and_its_repair(): void
    {
        $org = Org::first();
        $client = Client::create(['org_id' => $org->id, 'display_name' => 'Expired Client', 'status' => 'active']);

        $invite = Invite::createFor($org, $client, 'late@example.invalid');
        $invite->update(['expires_at' => now()->subDay()]);

        $response = $this->get(route('invites.show', $invite->token));

        $response->assertOk();
        $response->assertSee('This invite link expired');
        $response->assertSee('ask your caseworker to send a new invite');

        $user = (new AuthController)->linkUser('workos_late', 'late@example.invalid', 'Late Arriver');

        $this->assertNull((new AuthController)->attachInvite($user));
        $this->assertSame('expired', $invite->fresh()->status);
    }

    public function test_a_deactivated_client_cannot_sign_in_but_staff_still_see_their_history(): void
    {
        $org = Org::first();
        $client = Client::create([
            'org_id' => $org->id,
            'display_name' => 'Jordan',
            'status' => 'active',
        ]);

        $user = (new AuthController)->linkUser('workos_jordan', 'jordan@example.invalid', 'Jordan');
        // The real path to a client account: accept the org's invite link.
        Invite::createFor($org, $client, 'jordan@example.invalid');
        $user = (new AuthController)->attachInvite($user);

        $anchor = Anchor::record($client, 'A place to park the car', 'place');
        CompletionEvent::create([
            'anchor_id' => $anchor->id,
            'completed_at' => now(),
            'completed_by_user_id' => $user->id,
        ]);

        $controller = new AuthController;

        $this->assertNull($controller->signInBlock($user));

        $client->update(['status' => 'inactive']);

        $message = $controller->signInBlock($user->fresh());

        $this->assertStringContainsString('deactivated', $message);

        // The anchor and its completion event survive the deactivated account.
        $this->assertSame(1, $client->fresh()->anchors()->count());
        $this->assertTrue($client->fresh()->hasCompleted());
    }

    public function test_signing_out_returns_to_the_landing_page(): void
    {
        $user = User::create([
            'workos_user_id' => 'workos_signout',
            'org_id' => Org::first()->id,
            'role' => 'staff',
            'name' => 'Sign Out Test',
            'email' => 'signout@example.invalid',
        ]);

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->get('/dashboard')->assertRedirect('/login');
    }
}
