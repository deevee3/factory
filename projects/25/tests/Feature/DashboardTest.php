<?php

namespace Tests\Feature;

use App\Models\Anchor;
use App\Models\CompletionEvent;
use App\Models\Org;
use App\Models\OrgResource;
use Tests\Support\OrgFixture;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_staff_see_client_counts_completed_anchors_and_next_actions(): void
    {
        $org = Org::first();
        $staff = OrgFixture::staff($org);

        [, $client] = OrgFixture::clientUser($org, 'Dashboard Client');
        $anchor = Anchor::record($client, 'Friday 7pm kitchen reset', 'place');
        CompletionEvent::create([
            'anchor_id' => $anchor->id,
            'completed_at' => now(),
            'completed_by_user_id' => $staff->id,
        ]);

        $response = $this->actingAs($staff)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Cincinnati Housing Coalition');
        $response->assertSee('Clients: 1');
        $response->assertSee('Completed anchors: 1');
        $response->assertSee('Put one labeled bin in the room you use most.');
        $response->assertSee('completed');
    }

    public function test_a_signed_in_client_is_taken_to_their_own_home_page(): void
    {
        $org = Org::first();
        [$clientUser, $client] = OrgFixture::clientUser($org, 'Redirect Client');

        $this->actingAs($clientUser)->get(route('dashboard'))
            ->assertRedirect(route('clients.show', $client));
    }

    public function test_a_client_without_a_client_record_is_told_what_to_do(): void
    {
        $org = Org::first();
        $user = OrgFixture::user($org, 'client');

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertRedirect(route('help'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('send a new invite link', session('error'));
    }

    public function test_staff_add_edit_and_publish_org_resources_and_clients_read_them(): void
    {
        $org = Org::first();
        $staff = OrgFixture::staff($org);
        [$clientUser, $client] = OrgFixture::clientUser($org, 'Resource Reader');

        $response = $this->actingAs($staff)->post(route('resources.store'), [
            'title' => 'Legal aid clinic',
            'description' => 'Rent and eviction questions, twice a week.',
            'url' => 'https://cincinnatihousingcoalition.example/legal-aid',
            'referral_path' => 'Bring the anchor card from your Hearthline home page.',
        ]);

        $response->assertRedirect(route('resources.index'));
        $response->assertSessionHas('status');

        $resource = OrgResource::where('org_id', $org->id)->where('title', 'Legal aid clinic')->first();

        $this->assertNotNull($resource);
        $this->assertNotNull($resource->published_at);

        $clientPage = $this->actingAs($clientUser)->get(route('clients.show', $client));

        $clientPage->assertOk();
        $clientPage->assertSee('Legal aid clinic');
        // Pilot org: the referral path is not shown to a client.
        $clientPage->assertDontSee('Bring the anchor card');
    }

    public function test_a_paid_org_shows_the_referral_path_on_client_pages(): void
    {
        $org = Org::first();
        $org->update(['license_status' => 'paid']);

        OrgResource::create([
            'org_id' => $org->id,
            'title' => 'Storage and belongings help',
            'url' => 'https://cincinnatihousingcoalition.example/storage',
            'referral_path' => 'Bring the anchor card from your Hearthline home page to the front desk.',
            'published_at' => now(),
        ]);

        [$clientUser, $client] = OrgFixture::clientUser($org, 'Paid Org Reader');

        $response = $this->actingAs($clientUser)->get(route('clients.show', $client));

        $response->assertOk();
        $response->assertSee('Bring the anchor card');
    }

    public function test_the_org_profile_holds_contact_details_and_the_pilot_limit(): void
    {
        $org = Org::first();
        $staff = OrgFixture::staff($org);

        $response = $this->actingAs($staff)->put(route('org.update'), [
            'name' => 'Cincinnati Housing Coalition',
            'contact_email' => 'pilot@cincinnatihousingcoalition.example',
            'max_clients' => 12,
        ]);

        $response->assertRedirect(route('org.show'));
        $response->assertSessionHas('status');

        $this->assertSame(12, $org->fresh()->maxClients());

        $page = $this->actingAs($staff)->get(route('org.show'));

        $page->assertOk();
        $page->assertSee('Pilot client limit');
    }

    public function test_a_signed_in_user_can_update_their_own_account_details(): void
    {
        $org = Org::first();
        $user = OrgFixture::user($org, 'staff');

        $response = $this->actingAs($user)->put(route('account.update'), [
            'name' => 'Case Manager',
            'email' => 'case.manager@example.invalid',
            'notification_preferences' => false,
        ]);

        $response->assertRedirect(route('account.show'));

        $fresh = $user->fresh();

        $this->assertSame('Case Manager', $fresh->name);
        $this->assertSame('case.manager@example.invalid', $fresh->email);
        $this->assertFalse($fresh->notification_preferences);
    }
}
