<?php

namespace Tests\Feature;

use App\Models\MarketPrice;
use App\Models\Trip;
use App\Models\User;
use Tests\TestCase;

class MarketPriceTest extends TestCase
{
    public function test_a_trip_with_no_market_price_skips_the_market_rules(): void
    {
        $user = User::factory()->create(['workos_id' => 'noprice_'.uniqid()]);

        $trip = Trip::create([
            'user_id' => $user->id,
            'trip_date' => '2026-06-22',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 20,
        ]);

        $this->actingAs($user)->get('/market-prices')->assertOk()->assertSee('No prices recorded yet');

        $this->assertSame(0, $trip->recommendations()->count());
    }

    public function test_recording_a_price_stores_it_updates_the_trip_and_unlocks_the_sell_today_call(): void
    {
        $user = User::factory()->create(['workos_id' => 'price_'.uniqid()]);

        $trip = Trip::create([
            'user_id' => $user->id,
            'trip_date' => '2026-06-22',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 20,
        ]);

        $response = $this->actingAs($user)->post('/market-prices', [
            'trip_id' => $trip->id,
            'price_per_lb' => 14.5,
            'source_note' => 'Dock price, Wharf 3',
        ]);

        $response->assertRedirect('/market-prices');
        $response->assertSessionHas('status');

        $this->assertSame(1, MarketPrice::where('trip_id', $trip->id)->count());
        $this->assertSame(14.5, (float) $trip->refresh()->market_price);

        $recommendation = $trip->recommendations()->first();
        $this->assertNotNull($recommendation);
        $this->assertSame('Return to same location and sell today', $recommendation->recommendation_text);

        $this->actingAs($user)->get('/market-prices')->assertOk()->assertSee('$14.50');
    }

    public function test_a_price_cannot_be_recorded_on_someone_else_s_trip(): void
    {
        $trip = Trip::create([
            'user_id' => User::factory()->create(['workos_id' => 'owner_'.uniqid()])->id,
            'trip_date' => '2026-06-22',
            'location' => 'Harbor A',
            'weather' => 'clear',
            'catch_count' => 12,
        ]);

        $intruder = User::factory()->create(['workos_id' => 'intruder_'.uniqid()]);

        $response = $this->actingAs($intruder)->post('/market-prices', [
            'trip_id' => $trip->id,
            'price_per_lb' => 12,
        ]);

        $response->assertRedirect('/market-prices');
        $response->assertSessionHas('error');
        $this->assertSame(0, MarketPrice::where('trip_id', $trip->id)->count());
    }
}
