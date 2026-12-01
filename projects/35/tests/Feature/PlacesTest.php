<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\PlaceRule;
use App\Models\Rsvp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlacesTest extends TestCase
{
    use RefreshDatabase;

    protected function seedDayOneData(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    protected function member(string $email = 'member@example.com'): User
    {
        return User::create([
            'workos_user_id' => 'workos_'.md5($email),
            'email' => $email,
            'display_name' => 'Test Member',
        ]);
    }

    public function test_landing_page_shows_seeded_places_and_filters_without_sign_in(): void
    {
        $this->seedDayOneData();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Cincinnati Run Club');
        $response->assertSee('Cincinnati Sauna Club');
        $response->assertSee('Over-the-Rhine Neighborhood Club');
        $response->assertSee('Cincinnati Public Library Downtown');
        $response->assertSee('Cincinnati Maker Space Open Night');
        $response->assertSee('Free');
        $response->assertSee('Nearby');
        // PRD: "Join button is disabled for visitors".
        $response->assertSee('Sign in to join');
        $response->assertSee('<button type="button" class="button button-disabled" disabled>', false);
    }

    public function test_each_filter_keyword_applies_its_stored_rule(): void
    {
        $this->seedDayOneData();

        $expected = [
            'Free' => 3,
            'Nearby' => 4,
            'Recurring' => 5,
            'Quiet' => 3,
            'Active' => 2,
        ];

        foreach ($expected as $keyword => $count) {
            $rule = PlaceRule::where('keyword', $keyword)->first();

            $this->assertNotNull($rule, "No tpf_place_rules row for keyword {$keyword}.");

            $response = $this->get('/places?filter='.$keyword);
            $response->assertOk();

            $this->assertSame(
                $count,
                Place::filteredBy($rule)->count(),
                "Filter {$keyword} expected {$count} places."
            );
        }
    }

    public function test_guests_are_sent_to_sign_in_for_account_pages(): void
    {
        foreach (['/dashboard', '/billing', '/settings', '/venue/dashboard'] as $path) {
            $this->get($path)->assertRedirect('/sign-in');
        }
    }

    public function test_a_member_can_join_cancel_and_bring_a_friend(): void
    {
        $this->seedDayOneData();

        $member = $this->member();
        $place = Place::where('name', 'Cincinnati Run Club')->first();

        $this->actingAs($member)
            ->post("/places/{$place->id}/rsvp")
            ->assertRedirect("/places/{$place->id}");

        $this->assertSame(1, $place->joinCount());

        $this->actingAs($member)
            ->post("/places/{$place->id}/bring-friend", ['bring_friend' => true])
            ->assertRedirect("/places/{$place->id}");

        $rsvp = Rsvp::where('place_id', $place->id)->where('user_id', $member->id)->first();
        $this->assertTrue($rsvp->bring_friend);

        $this->actingAs($member)
            ->get("/places/{$place->id}")
            ->assertSee('You are on the list');

        $this->actingAs($member)
            ->post("/places/{$place->id}/cancel-rsvp")
            ->assertRedirect("/places/{$place->id}");

        $this->assertSame(0, $place->joinCount());
        $this->assertSame('cancelled', Rsvp::where('place_id', $place->id)->where('user_id', $member->id)->first()->status);
    }

    public function test_join_count_only_counts_real_rsvp_rows(): void
    {
        $this->seedDayOneData();

        $place = Place::where('name', 'Cincinnati Run Club')->first();
        $place->featured = true; // column value alone must never show the badge

        $this->assertSame(0, $place->joinCount());

        Rsvp::create(['place_id' => $place->id, 'user_id' => $this->member('a@example.com')->id, 'status' => 'joined']);
        Rsvp::create(['place_id' => $place->id, 'user_id' => $this->member('b@example.com')->id, 'status' => 'joined']);
        Rsvp::create(['place_id' => $place->id, 'user_id' => $this->member('c@example.com')->id, 'status' => 'cancelled']);

        $this->assertSame(2, $place->joinCount());

        // PRD failure mode: "Join counter shows 0 (no RSVP rows)" — a place with
        // no joined RSVPs must read 0.
        $this->assertSame(0, Place::where('name', 'Cincinnati Sauna Club')->first()->joinCount());
    }

    public function test_venue_claim_is_recorded_as_pending(): void
    {
        $this->seedDayOneData();

        $this->actingAs($this->member('host@example.com'))
            ->post('/venue/claim', [
                'venue_name' => 'Walnut Street Porch Club',
                'email' => 'host@example.com',
            ])
            ->assertRedirect('/venue/claim');

        $this->assertSame('pending', \App\Models\VenueRequest::where('email', 'host@example.com')->first()->status);
    }

    public function test_sign_in_without_a_configured_workos_app_reports_the_problem(): void
    {
        config(['workos.client_id' => 'client_your_albert_pass_client_id']);
        config(['workos.api_key' => '<redacted_albert_pass_api_key>']);

        $response = $this->get('/auth/start');

        $response->assertRedirect('/sign-in');
        $response->assertSessionHas('error');
    }

    public function test_a_signed_in_member_reaches_every_account_page(): void
    {
        $this->seedDayOneData();

        $member = $this->member('runner@example.com');
        $place = Place::where('name', 'Cincinnati Run Club')->first();

        Rsvp::create(['place_id' => $place->id, 'user_id' => $member->id, 'status' => 'joined', 'bring_friend' => true]);

        foreach (['/dashboard', '/rsvps', '/settings', '/venue/claim', '/billing', "/places/{$place->id}"] as $path) {
            $response = $this->actingAs($member)->get($path);
            $response->assertOk();
        }

        // A member with no venue gets the claim flow, not an empty dashboard.
        $this->actingAs($member)
            ->get('/venue/dashboard')
            ->assertRedirect('/venue/claim');

        $this->actingAs($member)
            ->get('/dashboard')
            ->assertSee('Your RSVP: joined')
            ->assertSee('bringing a friend');
    }
}
