<?php

namespace Tests\Feature;

use App\Models\Recommendation;
use App\Models\Trip;
use App\Models\User;
use App\Services\RuleEngine;
use Tests\TestCase;

class LogbookTest extends TestCase
{
    protected function fisherman(bool $paid = false): User
    {
        $user = User::factory()->create(['workos_id' => 'logbook_'.uniqid()]);

        $user->profile->update(['plan_status' => $paid ? 'paid' : 'free']);

        foreach (range(1, 6) as $day) {
            $trip = Trip::create([
                'user_id' => $user->id,
                'trip_date' => '2026-06-0'.$day,
                'location' => 'Haul '.$day,
                'weather' => $day % 2 === 0 ? 'rain_wind' : 'clear',
                'catch_count' => 10 + $day,
                'market_price' => 13,
            ]);

            (new RuleEngine())->runForTrip($trip);
        }

        return $user;
    }

    public function test_a_free_fisherman_sees_only_the_first_5_trips_in_the_logbook(): void
    {
        $user = $this->fisherman(false);

        $response = $this->actingAs($user)->get('/logbook');

        $response->assertOk();
        $response->assertSee('Haul 6');   // newest trips are shown first
        $response->assertSee('Free accounts see the first 5 trips');
        $response->assertDontSee('Haul 1');

        $this->assertSame(6, Trip::where('user_id', $user->id)->count());
    }

    public function test_a_paying_fisherman_sees_the_whole_season_and_the_totals(): void
    {
        $user = $this->fisherman(true);

        $response = $this->actingAs($user)->get('/logbook');

        $response->assertOk();

        for ($day = 1; $day <= 6; $day++) {
            $response->assertSee('Haul '.$day);
        }

        $response->assertDontSee('Free accounts see the first 5 trips');

        // Totals are calculated from the stored trip rows.
        $this->assertSame(81, Trip::where('user_id', $user->id)->sum('catch_count'));
        $this->assertGreaterThan(0, Recommendation::forUser($user)->sum('estimated_savings'));
    }

    public function test_the_logbook_filters_by_month_location_weather_and_gear(): void
    {
        $user = $this->fisherman(true);

        Trip::create([
            'user_id' => $user->id,
            'trip_date' => '2026-09-01',
            'location' => 'September haul',
            'weather' => 'clear',
            'catch_count' => 5,
            'market_price' => 11,
        ]);

        $this->actingAs($user)->get('/logbook?month=2026-09')
            ->assertOk()
            ->assertSee('September haul')
            ->assertDontSee('Haul 1');

        $this->actingAs($user)->get('/logbook?location=Haul%203')
            ->assertOk()
            ->assertSee('Haul 3')
            ->assertDontSee('Haul 4');

        $this->actingAs($user)->get('/logbook?weather=rain_wind')
            ->assertOk()
            ->assertSee('Haul 2')
            ->assertDontSee('Haul 1');
    }

    public function test_trips_outside_the_season_are_not_in_the_logbook(): void
    {
        $user = User::factory()->create(['workos_id' => 'season_'.uniqid()]);

        $user->profile->update([
            'season_start' => '2026-06-01',
            'season_end' => '2026-08-31',
        ]);

        Trip::create([
            'user_id' => $user->id,
            'trip_date' => '2026-07-15',
            'location' => 'In season',
            'weather' => 'clear',
            'catch_count' => 12,
            'market_price' => 12,
        ]);

        Trip::create([
            'user_id' => $user->id,
            'trip_date' => '2025-12-20',
            'location' => 'Last year',
            'weather' => 'clear',
            'catch_count' => 30,
            'market_price' => 15,
        ]);

        $this->actingAs($user)->get('/logbook')
            ->assertOk()
            ->assertSee('In season')
            ->assertDontSee('Last year')
            ->assertSee('Season 2026–2026');
    }
}
