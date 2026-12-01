<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use App\Models\UserItem;
use Tests\TestCase;

class LookupTest extends TestCase
{
    public function test_searching_returns_matches_with_the_stored_score_and_band(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);

        $response = $this->actingAs($user)->get('/items?q=cereal');

        $response->assertOk();
        $response->assertSee('Matches for');
        $response->assertSee('Breakfast cereal');
        $response->assertSee('Watch');
    }

    public function test_a_free_user_sees_the_sample_items_but_not_the_full_database(): void
    {
        $free = User::factory()->create(['workos_user_id' => 'free_maya']);
        $paid = User::factory()->create(['workos_user_id' => 'paid_maya', 'plan_status' => 'paid']);

        $this->actingAs($free)->get('/items?q=yogurt')->assertOk()->assertDontSee('Flavored yogurt');
        $this->actingAs($paid)->get('/items?q=yogurt')->assertOk()->assertSee('Flavored yogurt');
    }

    public function test_unknown_text_is_scored_by_the_keyword_rules(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);

        $response = $this->actingAs($user)->get('/items?q=frozen+waffles+with+syrup');

        $response->assertOk();
        $response->assertSee('in the database yet');
        $response->assertSee('ultra-processed');
        $response->assertSee('high sugar');
    }

    public function test_adding_an_item_stores_it_and_scores_it_server_side(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);

        $response = $this->actingAs($user)->post('/items', ['name' => 'Potato chips']);

        $item = Item::where('name', 'Potato chips')->first();

        $this->assertNotNull($item);
        $this->assertSame('user', $item->source_type);
        $this->assertContains('ultra-processed', $item->flags());
        $response->assertRedirect('/items/'.$item->id);

        $this->actingAs($user)->get('/items/'.$item->id)->assertOk()->assertSee('Potato chips');
    }

    public function test_saving_an_item_creates_a_user_item_row(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);
        $item = Item::where('name', 'Soda')->first();

        $response = $this->actingAs($user)->post('/items/'.$item->id.'/save', ['notes' => 'Every afternoon']);

        $response->assertRedirect('/items/'.$item->id);
        $response->assertSessionHas('status');

        $this->assertSame(1, UserItem::count());
        $this->assertSame($user->id, UserItem::first()->user_id);
    }

    public function test_dashboard_shows_the_saved_item_and_the_plan_links(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'maya']);
        $item = Item::where('name', 'Chips')->first();

        $this->actingAs($user)->post('/items/'.$item->id.'/save');

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('concern');
        $response->assertSee('Chips');
        $response->assertSee('Next swap');
    }
}
