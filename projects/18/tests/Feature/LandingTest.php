<?php

namespace Tests\Feature;

use App\Models\Invite;
use App\Models\Post;
use App\Models\Room;
use App\Models\RoomRule;
use Tests\Support\SharedDatabaseIsDown;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use SharedDatabaseIsDown;

    public function test_the_landing_page_shows_the_product_the_demo_room_and_the_invite_code(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Quiet Den');
        $response->assertSee('A quiet room, not a public feed');
        $response->assertSee('Den Deal Room Demo');
        $response->assertSee('A small private room for trusted friends and deal hunters');
        $response->assertSee('DEN-DEALS-2026');
        $response->assertSee('Join demo room');
        $response->assertSee('Sign in');
        $response->assertSee('Create a room');
        // The PRD's pricing: free member and Host room at $9/mo.
        $response->assertSee('Free member');
        $response->assertSee('Host room');
        $response->assertSee('$9/mo');
    }

    public function test_the_landing_page_shows_the_five_seed_posts_and_the_room_rules(): void
    {
        $response = $this->get('/');

        $response->assertSee('Best local coffee shop for quiet work?');
        $response->assertSee('Deal: used kayak for $180');
        $response->assertSee('Recommendation: small private Discord alternative?');
        $response->assertSee('Question: who has a spare projector?');
        $response->assertSee('Deal: $120 for a used bike rack');
        // Rules come from den_rooms_rules, not a hard-coded list.
        $response->assertSee('max_members');
        $response->assertSee('public_discovery');
    }

    public function test_day_one_seed_data_is_one_room_one_invite_five_posts_and_the_prd_rules(): void
    {
        $this->assertSame(1, Room::count());
        $this->assertSame(1, Invite::count());
        $this->assertSame(5, Post::count());
        $this->assertSame(5, RoomRule::count());

        $room = Room::first();
        $this->assertSame('Den Deal Room Demo', $room->title);
        $this->assertSame('DEN-DEALS-2026', $room->invite_code);
        $this->assertSame('active', $room->status);
        $this->assertSame('true', $room->rule('require_invite'));
        $this->assertSame('true', $room->rule('allow_deals'));
        $this->assertSame('50', $room->rule('max_members'));
        $this->assertSame('false', $room->rule('public_discovery'));
        $this->assertSame('true', $room->rule('reply_enabled'));
    }

    public function test_the_landing_page_reports_a_database_problem_instead_of_crashing(): void
    {
        $this->sharedDatabaseIsDown();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('not reachable');
        // The product story is still readable without the database.
        $response->assertSee('A quiet room, not a public feed');
    }
}
