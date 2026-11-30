<?php

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\DrawCard;
use App\Models\Item;
use App\Models\Reaction;
use App\Models\SavedItem;
use App\Models\User;
use Tests\TestCase;

class DrawTest extends TestCase
{
    private function user(): User
    {
        return User::create([
            'workos_id' => 'workos_maya',
            'email' => 'maya@example.com',
            'name' => 'Maya',
        ]);
    }

    public function test_a_signed_in_user_gets_five_cards_with_a_why_this_shows_up_line(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $response = $this->get('/draw?prompt=stuck+on+pricing');
        $response->assertRedirect();

        $draw = Draw::where('user_id', $user->id)->first();
        $this->assertNotNull($draw);

        $page = $this->get(route('draws.show', $draw->id));
        $page->assertOk();
        $page->assertSee('Five cards you were not looking for');
        $page->assertSee('stuck on pricing');
        $page->assertSee('Interesting');
        $page->assertSee('Not for me');
        $page->assertSee('Save');

        $this->assertSame(5, DrawCard::where('draw_id', $draw->id)->count());

        foreach (DrawCard::where('draw_id', $draw->id)->get() as $card) {
            $this->assertNotEmpty($card->item->title);
            $this->assertNotEmpty($card->item->why_unexpected);
        }
    }

    public function test_a_blank_prompt_still_draws_five_cards(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->get('/draw')->assertRedirect();

        $this->assertSame(5, DrawCard::where('draw_id', Draw::first()->id)->count());
    }

    public function test_a_saved_card_is_stored_and_confirmed_on_the_draw_page(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->get('/draw?prompt=tools');
        $draw = Draw::first();
        $card = DrawCard::where('draw_id', $draw->id)->orderBy('position')->first();

        $response = $this->post(route('draws.react', $draw->id), [
            'item_id' => $card->item_id,
            'reaction' => 'save',
        ]);

        $response->assertRedirect(route('draws.show', $draw->id));
        $response->assertSessionHas('status');

        $this->assertSame(1, SavedItem::count());
        $this->assertSame($card->item_id, SavedItem::first()->item_id);

        $this->get(route('draws.show', $draw->id))->assertSee('to your deck');
    }

    public function test_reactions_are_recorded_as_feedback_that_steers_the_next_draw(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->get('/draw?prompt=tools');
        $draw = Draw::first();
        $card = DrawCard::where('draw_id', $draw->id)->orderBy('position')->first();

        $this->post(route('draws.react', $draw->id), [
            'item_id' => $card->item_id,
            'reaction' => 'not_for_me',
        ])->assertRedirect();

        $this->assertSame(1, Reaction::count());
        $this->assertSame('not_for_me', Reaction::first()->reaction);
        $this->assertSame($card->item->category, Reaction::first()->item->category);
    }

    public function test_an_unknown_reaction_is_rejected_and_stores_nothing(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->get('/draw?prompt=tools');
        $draw = Draw::first();
        $card = DrawCard::where('draw_id', $draw->id)->first();

        $response = $this->post(route('draws.react', $draw->id), [
            'item_id' => $card->item_id,
            'reaction' => 'maybe',
        ]);

        $response->assertSessionHasErrors('reaction');
        $this->assertSame(0, Reaction::count());
    }

    public function test_a_reaction_for_a_card_that_is_not_in_the_draw_is_reported(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->get('/draw?prompt=tools');
        $draw = Draw::first();

        // A card from the base deck that this particular draw did not return.
        $other = Item::whereNotIn('id', $draw->cards()->pluck('item_id')->all())->first();

        $response = $this->post(route('draws.react', $draw->id), [
            'item_id' => $other->id,
            'reaction' => 'save',
        ]);

        $response->assertRedirect(route('draws.show', $draw->id));
        $response->assertSessionHas('error');
        $this->assertSame(0, SavedItem::count());
    }

    public function test_the_history_page_lists_every_draw_with_its_prompt_and_categories(): void
    {
        $user = $this->user();
        $this->actingAs($user);

        $this->get('/draw?prompt=first+draw');
        $this->get('/draw?prompt=second+draw');

        $response = $this->get('/history');
        $response->assertOk();
        $response->assertSee('first draw');
        $response->assertSee('second draw');
        $response->assertSee('Categories');
    }

    public function test_you_cannot_open_another_users_draw(): void
    {
        $owner = $this->user();
        $this->actingAs($owner);
        $this->get('/draw?prompt=mine');
        $draw = Draw::first();

        $other = User::create(['workos_id' => 'workos_other', 'email' => 'other@example.com', 'name' => 'Other']);
        $this->actingAs($other);

        $this->get(route('draws.show', $draw->id))->assertForbidden();
    }
}
