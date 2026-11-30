<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\Support\SharedDatabaseIsDown;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use SharedDatabaseIsDown;

    public function test_the_account_page_shows_the_signed_in_user_and_the_database_status(): void
    {
        $user = User::factory()->create(['name' => 'Nadia', 'email' => 'nadia@example.com']);

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
        $response->assertSee('Nadia');
        $response->assertSee('nadia@example.com');
        // Tests run disconnected from the shared Postgres, on local SQLite.
        $response->assertSee('Disconnected — running on local SQLite (SHARED_DB_ENABLED=false)');
        // The shared iMac database is namespaced per app.
        $response->assertSee('quiet_den');
        $response->assertSee('den_rooms_');
    }

    public function test_the_account_page_reports_an_unreachable_shared_database(): void
    {
        $user = User::factory()->create();
        $this->sharedDatabaseIsDown();

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
        $response->assertSee('the host is not reachable right now');
        // The page still renders: the app is deployed, it just cannot read data.
        $response->assertSee('App status');
    }

    public function test_the_account_name_can_be_updated(): void
    {
        $user = User::factory()->create(['name' => 'Nadia']);

        $response = $this->actingAs($user)->put('/settings', ['name' => 'Nadia Veling']);

        $response->assertRedirect('/settings');
        $response->assertSessionHas('status', 'Account updated.');
        $this->assertSame('Nadia Veling', User::find($user->id)->name);
    }

    public function test_the_account_name_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put('/settings', ['name' => '']);

        $response->assertSessionHasErrors('name');
    }

    public function test_signing_out_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_the_dashboard_lists_the_rooms_and_recent_posts_a_member_can_read(): void
    {
        $user = User::factory()->create(['name' => 'Member']);

        $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026'])->assertRedirect();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Den Deal Room Demo');
        $response->assertSee('Best local coffee shop for quiet work?');
        $response->assertSee('Join a room');
        // No subscription, so no room creation yet.
        $response->assertSee('needs a Host room subscription');
    }

    public function test_the_dashboard_still_responds_when_the_shared_database_is_unreachable(): void
    {
        $user = User::factory()->create();
        $this->sharedDatabaseIsDown();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('The shared database is not reachable right now');
        // Nothing is read, so no rooms are listed.
        $response->assertSee('No rooms yet');
    }
}
