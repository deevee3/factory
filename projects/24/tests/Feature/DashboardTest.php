<?php

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\Item;
use App\Models\SavedItem;
use App\Models\User;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_the_dashboard_shows_plan_saved_count_and_the_recent_draw(): void
    {
        $user = User::create([
            'workos_id' => 'workos_dashboard_maya',
            'email' => 'maya@example.com',
            'name' => 'Maya',
        ]);

        $this->actingAs($user);

        // The prompt typed on the landing page is carried into the session
        // by /auth/start, and the dashboard reads it back.
        $this->get('/auth/start?prompt=money+for+side+projects');

        $this->get('/draw?prompt=money+for+side+projects')->assertRedirect();

        $draw = Draw::where('user_id', $user->id)->first();
        $card = $draw->cards()->first();

        SavedItem::create([
            'user_id' => $user->id,
            'item_id' => $card->item_id,
            'created_at' => now(),
        ]);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Welcome back, Maya');
        $response->assertSee('Plan: free');
        $response->assertSee('Saved cards: 1');
        $response->assertSee('Recent draws');
        $response->assertSee('money for side projects');
        $response->assertSee('Surprise me');

        // A free user's dashboard never claims weekly sets are unlocked.
        $response->assertSee('Weekly card sets and exports are part of the Pilot plan');
        $this->assertSame(1, SavedItem::where('user_id', $user->id)->count());
        $this->assertNotNull(Item::find($card->item_id));
    }
}
