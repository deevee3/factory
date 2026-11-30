<?php

namespace Tests\Feature;

use App\Models\Invite;
use App\Models\Member;
use App\Models\Post;
use App\Models\Reply;
use App\Models\Room;
use App\Models\RoomRule;
use App\Models\User;
use Tests\TestCase;

class RoomTest extends TestCase
{
    public function test_joining_with_a_valid_invite_code_adds_the_user_as_a_member(): void
    {
        $user = User::factory()->create();
        $room = Room::first();

        $response = $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response->assertRedirect(route('rooms.feed', $room));
        $response->assertSessionHas('status', 'You are in Den Deal Room Demo.');
        $this->assertSame(1, Member::count());
        $this->assertSame($room->id, Member::first()->room_id);
        $this->assertSame('member', Member::first()->role);
    }

    public function test_the_join_page_carries_the_code_from_the_landing_page_link(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/join?code=DEN-DEALS-2026');

        $response->assertOk();
        $response->assertSee('DEN-DEALS-2026');
    }

    public function test_an_unknown_invite_code_is_not_found(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/join', ['code' => 'NOT-A-REAL-CODE']);

        $response->assertRedirect(route('join', ['code' => 'NOT-A-REAL-CODE']));
        $response->assertSessionHas('error', 'Invite code not found');
        $this->assertSame(0, Member::count());
    }

    public function test_an_expired_invite_code_does_not_open_a_room(): void
    {
        $user = User::factory()->create();
        Invite::first()->update(['expires_at' => now()->subMinute()]);

        $response = $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response->assertSessionHas('error', 'Invite code not found');
        $this->assertSame(0, Member::count());
    }

    public function test_an_inactive_room_cannot_be_joined_even_with_its_code(): void
    {
        $user = User::factory()->create();
        Room::first()->update(['status' => 'inactive']);

        $response = $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response->assertRedirect(route('join', ['code' => 'DEN-DEALS-2026']));
        $response->assertSessionHas('error', 'Room is not active');
        $this->assertSame(0, Member::count());
    }

    public function test_joining_twice_is_reported_as_already_a_member(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response = $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response->assertRedirect(route('join', ['code' => 'DEN-DEALS-2026']));
        $response->assertSessionHas('error', 'You are already in this room');
        $this->assertSame(1, Member::count());
    }

    public function test_the_max_members_rule_blocks_the_next_join(): void
    {
        $occupant = User::factory()->create();
        $latecomer = User::factory()->create();

        RoomRule::where('rule_key', 'max_members')->update(['rule_value' => '1']);

        $this->actingAs($occupant)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response = $this->actingAs($latecomer)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response->assertRedirect(route('join', ['code' => 'DEN-DEALS-2026']));
        $response->assertSessionHas('error', 'Room is full: the host set a limit of 1 members');
        $this->assertSame(1, Member::count());
    }

    public function test_a_member_can_read_the_room_feed_and_copy_the_invite_code(): void
    {
        $user = User::factory()->create();
        $room = Room::first();
        $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response = $this->actingAs($user)->get(route('rooms.feed', $room));

        $response->assertOk();
        $response->assertSee('Den Deal Room Demo');
        $response->assertSee('Best local coffee shop for quiet work?');
        $response->assertSee('Copy invite code');
        $response->assertSee('DEN-DEALS-2026');
    }

    public function test_a_non_member_cannot_read_a_room_feed(): void
    {
        $outsider = User::factory()->create();
        $room = Room::first();

        $response = $this->actingAs($outsider)->get(route('rooms.feed', $room));

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error', 'You are not a member of this room. Rooms are invite-only.');
    }

    public function test_a_member_can_post_and_the_post_appears_in_the_feed(): void
    {
        $user = User::factory()->create();
        $room = Room::first();
        $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response = $this->actingAs($user)->post(route('rooms.posts.store', $room), [
            'title' => 'Deal: standing desk for $90',
            'body' => 'Neighbor is selling one, works fine.',
            'deal_price' => '$90',
            'deal_link' => 'https://example.com/standing-desk',
        ]);

        $response->assertRedirect(route('rooms.feed', $room));
        $this->assertSame(6, Post::count());

        $post = Post::latest('id')->first();
        $this->assertSame($room->id, $post->room_id);
        $this->assertSame($user->id, $post->author_user_id);
        $this->assertSame('$90', $post->deal_price);

        $this->actingAs($user)->get(route('rooms.feed', $room))
            ->assertSee('Deal: standing desk for $90');
    }

    public function test_deals_are_rejected_when_the_room_rule_disallows_them(): void
    {
        $user = User::factory()->create();
        $room = Room::first();
        $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);
        RoomRule::where('rule_key', 'allow_deals')->update(['rule_value' => 'false']);

        $response = $this->actingAs($user)->post(route('rooms.posts.store', $room), [
            'title' => 'Deal: bike for $50',
            'body' => 'Should have been allowed.',
            'deal_price' => '$50',
        ]);

        $response->assertRedirect(route('rooms.feed', $room));
        $response->assertSessionHas('error', 'Deals are not allowed in this room.');
        $this->assertSame(5, Post::count());
    }

    public function test_a_member_can_reply_to_a_post(): void
    {
        $user = User::factory()->create();
        $room = Room::first();
        $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);
        $post = Post::first();

        $response = $this->actingAs($user)->post(route('posts.replies.store', $post), [
            'body' => 'Blue Bottle on Elm, quietest in the morning.',
        ]);

        $response->assertRedirect(route('rooms.feed', $room));
        $this->assertSame(1, Reply::count());
        $this->assertSame($post->id, Reply::first()->post_id);
        $this->assertSame($user->id, Reply::first()->author_user_id);

        $this->actingAs($user)->get(route('rooms.feed', $room))
            ->assertSee('Blue Bottle on Elm, quietest in the morning.');
    }

    public function test_replies_are_blocked_when_the_room_rule_disables_them(): void
    {
        $user = User::factory()->create();
        $room = Room::first();
        $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);
        RoomRule::where('rule_key', 'reply_enabled')->update(['rule_value' => 'false']);

        $response = $this->actingAs($user)->post(route('posts.replies.store', Post::first()), [
            'body' => 'Should not be possible.',
        ]);

        $response->assertRedirect(route('rooms.feed', $room));
        $response->assertSessionHas('error', 'Replies are not enabled in this room.');
        $this->assertSame(0, Reply::count());
    }

    public function test_a_read_only_room_blocks_posts_and_replies_but_still_reads(): void
    {
        $user = User::factory()->create();
        $room = Room::first();
        $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);
        $room->update(['status' => 'past_due']);

        $postResponse = $this->actingAs($user)->post(route('rooms.posts.store', $room), [
            'title' => 'Should not be posted',
            'body' => 'Room is read-only.',
        ]);
        $postResponse->assertRedirect(route('rooms.feed', $room));
        $postResponse->assertSessionHas('error', 'This room is read-only: its subscription is past_due.');

        $replyResponse = $this->actingAs($user)->post(route('posts.replies.store', Post::first()), [
            'body' => 'Should not work either',
        ]);
        $replyResponse->assertSessionHas('error', 'This room is read-only: its subscription is past_due.');

        // Reading still works.
        $this->actingAs($user)->get(route('rooms.feed', $room))->assertOk();
        $this->assertSame(5, Post::count());
        $this->assertSame(0, Reply::count());
    }

    public function test_a_member_can_leave_a_room_and_then_loses_access(): void
    {
        $user = User::factory()->create();
        $room = Room::first();
        $this->actingAs($user)->post('/join', ['code' => 'DEN-DEALS-2026']);

        $response = $this->actingAs($user)->post(route('rooms.leave', $room));

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('status', 'You left Den Deal Room Demo.');
        $this->assertSame(0, Member::count());

        $this->actingAs($user)->get(route('rooms.feed', $room))->assertRedirect('/dashboard');
    }
}
