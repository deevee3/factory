<?php

namespace Tests\Feature;

use App\Models\GearIssue;
use App\Models\Profile;
use App\Models\Recommendation;
use App\Models\Trip;
use App\Models\User;
use Tests\TestCase;

class TripLogTest extends TestCase
{
    protected function fisherman(): User
    {
        return User::factory()->create(['workos_id' => 'fisherman_'.uniqid()]);
    }

    public function test_a_saved_trip_lands_in_the_trips_table_and_creates_recommendations(): void
    {
        $user = $this->fisherman();

        $response = $this->actingAs($user)->post('/trips', [
            'trip_date' => '2026-06-12',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 22,
            'gear_issue_type' => '',
            'market_price' => 14,
            'notes' => 'Good run, sold at the dock.',
        ]);

        $trip = Trip::where('user_id', $user->id)->first();

        $this->assertNotNull($trip);
        $this->assertSame(22, $trip->catch_count);
        $response->assertRedirect('/trips/'.$trip->id);

        // A saved trip creates recommendation rows in the shared database.
        $this->assertSame(1, Recommendation::where('trip_id', $trip->id)->count());
        $this->assertSame('Return to same location and sell today', $trip->recommendations()->first()->recommendation_text);
        $this->assertNotNull(Profile::where('user_id', $user->id)->value('last_recommendation_run_at'));
    }

    public function test_trip_detail_edit_mark_outcome_and_delete_all_update_the_trip(): void
    {
        $user = $this->fisherman();

        $trip = Trip::create([
            'user_id' => $user->id,
            'trip_date' => '2026-06-12',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 22,
            'market_price' => 14,
        ]);

        $this->actingAs($user)->get('/trips/'.$trip->id)->assertOk();

        $this->actingAs($user)->put('/trips/'.$trip->id, [
            'trip_date' => '2026-06-13',
            'location' => 'Harbor C',
            'weather' => 'rain_wind',
            'catch_count' => 6,
            'market_price' => 7,
        ])->assertRedirect('/trips/'.$trip->id);

        $trip->refresh();
        $this->assertSame('Harbor C', $trip->location);

        $this->actingAs($user)->post('/trips/'.$trip->id.'/outcome', ['outcome' => 'wasted'])->assertRedirect();
        $this->assertSame('wasted', $trip->refresh()->outcome);

        $this->actingAs($user)->delete('/trips/'.$trip->id)->assertRedirect('/dashboard');
        $this->assertSame(0, Trip::where('user_id', $user->id)->count());
        // Deleting a trip removes its recommendations and gear issues with it.
        $this->assertSame(0, Recommendation::where('trip_id', $trip->id)->count());
        $this->assertSame(0, GearIssue::where('trip_id', $trip->id)->count());
    }

    public function test_a_trip_without_weather_is_not_saved_and_shows_a_validation_error(): void
    {
        $user = $this->fisherman();

        $response = $this->actingAs($user)->post('/trips', [
            'trip_date' => '2026-06-12',
            'location' => 'Harbor A',
            'catch_count' => 10,
        ]);

        // Laravel redirects back to the form; the trip is not saved.
        $response->assertRedirect();
        $response->assertSessionHasErrors('weather');
        $this->assertSame(0, Trip::where('user_id', $user->id)->count());
    }

    public function test_a_trip_without_a_market_price_saves_but_warns_that_market_recommendations_are_unavailable(): void
    {
        $user = $this->fisherman();

        $response = $this->actingAs($user)->post('/trips', [
            'trip_date' => '2026-06-12',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 8,
        ]);

        $trip = Trip::where('user_id', $user->id)->first();

        $this->assertNotNull($trip);
        $this->assertNull($trip->market_price);

        $warnings = session('warnings', []);
        $this->assertNotEmpty($warnings);
        $this->assertStringContainsString('No market price recorded', $warnings[0]);
    }

    public function test_a_duplicate_date_and_location_is_allowed_but_warned_about(): void
    {
        $user = $this->fisherman();

        $payload = [
            'trip_date' => '2026-06-12',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 12,
            'market_price' => 13,
        ];

        $this->actingAs($user)->post('/trips', $payload);
        $response = $this->actingAs($user)->post('/trips', $payload);

        $this->assertSame(2, Trip::where('user_id', $user->id)->count());
        $this->assertStringContainsString('Another trip already exists', session('warnings')[0]);
    }

    public function test_a_free_fisherman_is_blocked_after_5_trips_with_an_upgrade_prompt(): void
    {
        $user = $this->fisherman();

        for ($day = 1; $day <= 5; $day++) {
            $this->actingAs($user)->post('/trips', [
                'trip_date' => '2026-06-0'.$day,
                'location' => 'Harbor A',
                'weather' => 'clear',
                'catch_count' => 10,
                'market_price' => 10,
            ])->assertRedirect();
        }

        $this->assertSame(5, Trip::where('user_id', $user->id)->count());

        $response = $this->actingAs($user)->post('/trips', [
            'trip_date' => '2026-06-06',
            'location' => 'Harbor B',
            'weather' => 'clear',
            'catch_count' => 14,
            'market_price' => 12,
        ]);

        $response->assertRedirect('/trips/create');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Free accounts log 5 trips', session('error'));
        $this->assertSame(5, Trip::where('user_id', $user->id)->count());

        // The form itself says so before the fisherman types anything.
        $this->actingAs($user)->get('/trips/create')->assertOk()->assertSee('Free accounts log 5 trips');
    }

    public function test_a_paying_fisherman_logs_the_whole_season(): void
    {
        $user = $this->fisherman();
        $user->profile->update(['plan_status' => 'paid']);

        for ($day = 1; $day <= 6; $day++) {
            $this->actingAs($user)->post('/trips', [
                'trip_date' => '2026-06-0'.$day,
                'location' => 'Harbor A',
                'weather' => 'clear',
                'catch_count' => 10,
                'market_price' => 10,
            ])->assertRedirect();
        }

        $this->assertSame(6, Trip::where('user_id', $user->id)->count());
    }

    public function test_one_fisherman_cannot_touch_another_fisherman_s_trip(): void
    {
        $owner = $this->fisherman();
        $other = $this->fisherman();

        $trip = Trip::create([
            'user_id' => $owner->id,
            'trip_date' => '2026-06-12',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 12,
        ]);

        $this->actingAs($other)->get('/trips/'.$trip->id)->assertForbidden();
        $this->actingAs($other)->delete('/trips/'.$trip->id)->assertForbidden();
        $this->assertSame(1, Trip::where('user_id', $owner->id)->count());
    }
}
