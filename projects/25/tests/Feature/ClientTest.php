<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invite;
use App\Models\Org;
use App\Models\PilotLimit;
use Tests\Support\OrgFixture;
use Tests\TestCase;

class ClientTest extends TestCase
{
    public function test_staff_create_a_client_and_the_invite_link_expires_seven_days_later(): void
    {
        $org = Org::first();
        $staff = OrgFixture::staff($org);

        $response = $this->actingAs($staff)->post('/clients', [
            'display_name' => 'Ana',
            'email' => 'ana@example.invalid',
            'housing_situation' => 'Two bedrooms on a shared lease',
        ]);

        $client = Client::where('org_id', $org->id)->where('display_name', 'Ana')->first();

        $this->assertNotNull($client);
        $response->assertRedirect(route('clients.show', $client));

        $invite = Invite::where('client_id', $client->id)->first();

        $this->assertNotNull($invite);
        $this->assertSame('pending', $invite->status);
        $this->assertTrue($invite->expires_at->gt(now()->addDays(6)));
        $this->assertTrue($invite->expires_at->lt(now()->addDays(8)));

        $this->get(route('invites.show', $invite->token))->assertOk()->assertSee('Ana');
    }

    public function test_clients_are_not_created_by_a_client_account(): void
    {
        $org = Org::first();
        [$user, $client] = OrgFixture::clientUser($org, 'Client Trying To Add');

        $response = $this->actingAs($user)->post('/clients', [
            'display_name' => 'Should Not Exist',
            'email' => 'nope@example.invalid',
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Only org staff', session('error'));

        $this->assertSame(0, Client::where('display_name', 'Should Not Exist')->count());
        $this->assertSame(1, Client::count());
    }

    public function test_the_pilot_limit_blocks_the_21st_client_and_names_the_repair(): void
    {
        $org = Org::first();
        $staff = OrgFixture::staff($org);

        for ($i = 1; $i <= 20; $i++) {
            Client::create([
                'org_id' => $org->id,
                'display_name' => 'Pilot Client '.$i,
                'status' => 'active',
            ]);
        }

        $this->assertSame(20, $org->maxClients());

        $response = $this->actingAs($staff)->post('/clients', [
            'display_name' => 'Twenty First Client',
            'email' => 'twentyfirst@example.invalid',
        ]);

        $response->assertRedirect('/clients');
        $response->assertSessionHas('error');

        $error = session('error');
        $this->assertStringContainsString('Pilot limit reached', $error);
        $this->assertStringContainsString('$1,000', $error);
        $this->assertStringContainsString('Billing', $error);

        $this->assertSame(20, Client::where('org_id', $org->id)->count());
    }

    public function test_a_paid_org_has_no_client_limit(): void
    {
        $org = Org::first();
        $org->update(['license_status' => 'paid']);

        $staff = OrgFixture::staff($org);

        for ($i = 1; $i <= 21; $i++) {
            Client::create([
                'org_id' => $org->id,
                'display_name' => 'Licensed Client '.$i,
                'status' => 'active',
            ]);
        }

        $response = $this->actingAs($staff)->post('/clients', [
            'display_name' => 'Licensed Client 22',
            'email' => 'licensed22@example.invalid',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame(22, Client::where('org_id', $org->id)->count());
        $this->assertNull($org->fresh()->maxClients());
    }

    public function test_staff_of_another_org_cannot_open_a_client_record(): void
    {
        $org = Org::first();
        [, $client] = OrgFixture::clientUser($org, 'Insider Client');

        $outsider = OrgFixture::staff(OrgFixture::org('Rival Housing Org'));

        $response = $this->actingAs($outsider)->get(route('clients.show', $client));

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('another organization', session('error'));
    }

    public function test_deactivating_a_client_keeps_the_record_for_staff_and_closes_it_for_the_client(): void
    {
        $org = Org::first();
        [$clientUser, $client] = OrgFixture::clientUser($org, 'Deactivated Client');
        $staff = OrgFixture::staff($org);

        $this->actingAs($staff)->post(route('clients.deactivate', $client))->assertRedirect(route('clients.show', $client));

        $this->assertSame('inactive', $client->fresh()->status);

        $response = $this->actingAs($clientUser)->get(route('clients.show', $client));

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('deactivated', session('error'));

        $this->actingAs($staff)->get(route('clients.show', $client))->assertOk();
    }

    public function test_the_client_home_shows_the_sample_anchor_until_a_real_anchor_is_saved(): void
    {
        $org = Org::first();
        [$clientUser, $client] = OrgFixture::clientUser($org, 'Sample Viewer');

        $response = $this->actingAs($clientUser)->get(route('clients.show', $client));

        $response->assertOk();
        $response->assertSee('Friday 7pm kitchen reset');
        $response->assertSee('This is the sample anchor');

        $this->actingAs($clientUser)->post(route('anchors.store', $client), [
            'anchor_text' => 'A place to keep my tools',
            'anchor_keyword' => 'Storage',
        ])->assertRedirect(route('clients.show', $client));

        $after = $this->actingAs($clientUser)->get(route('clients.show', $client));

        $after->assertOk();
        $after->assertSee('A place to keep my tools');
        $after->assertSee('Pack one bag of essentials and keep it in one place.');
        $after->assertDontSee('Friday 7pm kitchen reset');
    }

    public function test_pilot_limit_rows_are_created_by_the_seed_migration_for_the_named_buyer(): void
    {
        $limit = PilotLimit::where('org_id', Org::first()->id)->first();

        $this->assertSame(20, $limit->max_clients);
        $this->assertSame('pilot', $limit->paid_status);
    }
}
