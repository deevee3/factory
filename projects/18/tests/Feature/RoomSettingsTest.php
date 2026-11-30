<?php

namespace Tests\Feature;

use App\Models\BillingRecord;
use App\Models\Invite;
use App\Models\Member;
use App\Models\Room;
use App\Models\User;
use App\Services\StripeBilling;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\FakeStripeBilling;
use Tests\TestCase;

class RoomSettingsTest extends TestCase
{
    public function test_room_settings_are_host_only(): void
    {
        $member = User::factory()->create();
        $room = Room::first();
        $this->actingAs($member)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response = $this->actingAs($member)->get(route('rooms.settings', $room));

        $response->assertRedirect(route('rooms.feed', $room));
        $response->assertSessionHas('error', 'Room settings are open to the room host only.');
    }

    public function test_the_host_changes_the_title_invite_code_and_rules(): void
    {
        $host = User::factory()->create(['name' => 'Den Host']);
        $room = Room::first();
        $room->update(['host_user_id' => $host->id]);

        $response = $this->actingAs($host)->put(route('rooms.settings.update', $room), [
            'title' => 'Weekend Deals',
            'description' => 'Quiet weekend room',
            'invite_code' => 'DEN-WEEKEND-2026',
            'max_members' => 12,
        ]);

        $response->assertRedirect(route('rooms.settings', $room));
        $response->assertSessionHas('status', 'Room settings saved.');

        $room = Room::find($room->id);
        $this->assertSame('Weekend Deals', $room->title);
        $this->assertSame('Quiet weekend room', $room->description);
        $this->assertSame('DEN-WEEKEND-2026', $room->invite_code);
        $this->assertSame('12', $room->rule('max_members'));
        // allow_deals was not submitted, so the rule flips to false.
        $this->assertSame('false', $room->rule('allow_deals'));
        $this->assertSame('DEN-WEEKEND-2026', Invite::first()->code);
    }

    public function test_the_new_invite_code_is_the_only_one_that_works(): void
    {
        $host = User::factory()->create();
        $room = Room::first();
        $room->update(['host_user_id' => $host->id]);
        $this->actingAs($host)->put(route('rooms.settings.update', $room), [
            'title' => 'Weekend Deals',
            'invite_code' => 'DEN-WEEKEND-2026',
            'max_members' => 50,
        ]);

        $newUser = User::factory()->create();
        $this->actingAs($newUser)
            ->post('/join', ['code' => 'DEN-WEEKEND-2026'])
            ->assertRedirect(route('rooms.feed', $room));

        $this->actingAs(User::factory()->create())
            ->post('/join', ['code' => 'DEN-DEALS-2026'])
            ->assertSessionHas('error', 'Invite code not found');

        $this->assertSame(1, Member::count());
    }

    public function test_deleting_a_room_soft_deletes_it_and_disables_its_invite_codes(): void
    {
        $host = User::factory()->create();
        $member = User::factory()->create();
        $room = Room::first();
        $room->update(['host_user_id' => $host->id]);
        $this->actingAs($member)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response = $this->actingAs($host)->delete(route('rooms.delete', $room));

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('status', 'Room deleted. Its invite codes no longer open anything.');

        $trashed = Room::withTrashed()->find($room->id);
        $this->assertNotNull($trashed->deleted_at);
        $this->assertNotNull(Invite::first()->expires_at);
        $this->assertTrue(Invite::first()->expires_at->isPast());

        // The feed is gone and the old invite code opens nothing.
        $this->actingAs($member)->get(route('rooms.feed', $room))->assertNotFound();
        $this->actingAs(User::factory()->create())
            ->post('/join', ['code' => 'DEN-DEALS-2026'])
            ->assertSessionHas('error', 'Invite code not found');

        // The ex-member no longer sees the room on the dashboard.
        $this->actingAs($member)->get('/dashboard')->assertOk()->assertSee('No rooms yet');
    }

    public function test_only_the_host_can_delete_a_room(): void
    {
        $member = User::factory()->create();
        $room = Room::first();
        $this->actingAs($member)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response = $this->actingAs($member)->delete(route('rooms.delete', $room));

        $response->assertSessionHas('error', 'Only the room host can delete a room.');
        $this->assertNull(Room::find($room->id)->deleted_at);
    }

    public function test_a_room_created_by_a_subscribed_host_is_ready_to_join(): void
    {
        $this->app->bind(StripeBilling::class, FakeStripeBilling::class);
        config(['services.stripe.key' => 'pk_test_quiet_den']);
        config(['services.stripe.secret' => 'sk_test_quiet_den']);
        config(['services.stripe.price_host_room' => 'price_test_host_room']);

        $host = User::factory()->create(['name' => 'Den Host']);

        // An active billing record is what makes this host a paying host.
        $hostRoom = Room::create([
            'host_user_id' => $host->id,
            'title' => 'Existing room',
            'invite_code' => 'DEN-HOST-1',
            'status' => 'active',
        ]);
        BillingRecord::create([
            'room_id' => $hostRoom->id,
            'plan' => 'host_room',
            'status' => 'active',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($host)->post('/rooms/create', ['title' => 'Neighborhood Den']);
        $response->assertRedirect();

        $room = Room::where('title', 'Neighborhood Den')->first();
        $this->assertNotNull($room);
        $this->assertSame($host->id, $room->host_user_id);
        $this->assertSame('active', $room->status);
        $this->assertMatchesRegularExpression('/^DEN-[A-Z0-9]{6}$/', $room->invite_code);

        $joiner = User::factory()->create();
        $this->actingAs($joiner)->post('/join', ['code' => $room->invite_code])
            ->assertRedirect(route('rooms.feed', $room));
    }

    public function test_a_free_member_cannot_create_a_room(): void
    {
        $member = User::factory()->create();

        $response = $this->actingAs($member)->post('/rooms/create', ['title' => 'Not allowed']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error', 'Creating a room needs an active Host room subscription ($9/mo). Subscribe first.');
        $this->assertSame(1, Room::count());
    }
}
