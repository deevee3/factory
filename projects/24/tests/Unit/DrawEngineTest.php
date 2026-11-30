<?php

namespace Tests\Unit;

use App\Models\CategoryState;
use App\Models\CategoryWeight;
use App\Models\DrawCard;
use App\Models\Item;
use App\Models\Keyword;
use App\Models\User;
use App\Models\WeeklySet;
use App\Services\DrawEngine;
use Laravel\Cashier\Subscription;
use Tests\TestCase;

class DrawEngineTest extends TestCase
{
    private DrawEngine $engine;

    public function setUp(): void
    {
        parent::setUp();

        $this->engine = new DrawEngine();
    }

    public function test_day_one_seed_ships_the_prd_deck_keyword_map_and_scoring_table(): void
    {
        $this->assertSame(20, count(Item::baseDeck()));
        // Ten keyword rows: five exact-category boosts (+3) and five softer ones (+2).
        $this->assertSame(10, Keyword::count());

        foreach (Item::baseDeck() as $item) {
            $this->assertNotEmpty($item->title);
            $this->assertNotEmpty($item->why_unexpected);
        }

        $weights = CategoryWeight::all();
        $this->assertCount(5, $weights);

        foreach ($weights as $weight) {
            $this->assertSame(10, $weight->base_weight);
            $this->assertSame(5, $weight->saved_weight);
            $this->assertSame(7, $weight->interesting_weight);
            $this->assertSame(3, $weight->not_for_me_weight);
        }

        $this->assertSame(1, WeeklySet::count());
        $this->assertSame(5, Item::whereNotNull('weekly_set_id')->count());
    }

    public function test_the_keyword_map_boosts_the_matching_category(): void
    {
        $user = User::create(['workos_id' => 'w1', 'email' => 'a@example.com', 'name' => 'A']);

        $weights = $this->engine->categoryWeights($user, 'looking for a new tool');

        // "tool" (+3) and "new" (+2) both boost Tools.
        $this->assertSame(15, $weights['Tools']);
        $this->assertSame(10, $weights['Articles']);
    }

    public function test_a_single_keyword_boosts_its_category(): void
    {
        $user = User::create(['workos_id' => 'w2', 'email' => 'b@example.com', 'name' => 'B']);

        $weights = $this->engine->categoryWeights($user, 'I am lost');

        $this->assertSame(12, $weights['Topics']);
        $this->assertSame(10, $weights['Tools']);
    }

    public function test_saved_categories_weigh_less_than_untouched_ones(): void
    {
        $user = User::create(['workos_id' => 'w3', 'email' => 'c@example.com', 'name' => 'C']);

        CategoryState::record($user->id, 'Tools', 'save');

        $weights = $this->engine->categoryWeights($user, '');

        $this->assertSame(5, $weights['Tools']);
        $this->assertSame(10, $weights['Communities']);
    }

    public function test_not_for_me_and_interesting_reactions_change_the_weight(): void
    {
        $user = User::create(['workos_id' => 'w4', 'email' => 'd@example.com', 'name' => 'D']);

        CategoryState::record($user->id, 'Articles', 'not_for_me');
        CategoryState::record($user->id, 'Products', 'interesting');

        $weights = $this->engine->categoryWeights($user, '');

        $this->assertSame(3, $weights['Articles']);
        $this->assertSame(7, $weights['Products']);
    }

    public function test_a_draw_returns_five_cards_and_stores_them(): void
    {
        $user = User::create(['workos_id' => 'w5', 'email' => 'e@example.com', 'name' => 'E']);

        $draw = $this->engine->draw($user, 'money and people');

        $this->assertSame(5, DrawCard::where('draw_id', $draw->id)->count());
        $this->assertSame('money and people', $draw->prompt);
        $this->assertNotNull($user->settings()->last_draw_at);
    }

    public function test_a_category_never_repeats_more_than_twice_in_a_row(): void
    {
        $user = User::create(['workos_id' => 'w6', 'email' => 'f@example.com', 'name' => 'F']);

        // Force the engine to take Tools whenever it can: the row constraint
        // has to break the streak.
        $alwaysTools = fn (array $candidates): string => isset($candidates['Tools']) ? 'Tools' : array_key_first($candidates);

        for ($i = 0; $i < 10; $i++) {
            $draw = $this->engine->draw($user, '', $alwaysTools);
            $sequence = DrawCard::where('draw_id', $draw->id)
                ->orderBy('position')
                ->pluck('category')
                ->all();

            for ($p = 2; $p < count($sequence); $p++) {
                $this->assertFalse(
                    $sequence[$p] === $sequence[$p - 1] && $sequence[$p] === $sequence[$p - 2],
                    'Three of the same category in a row: ['.implode(', ', $sequence).']'
                );
            }
        }
    }

    public function test_a_free_user_never_draws_a_weekly_set_card(): void
    {
        $user = User::create(['workos_id' => 'w7', 'email' => 'g@example.com', 'name' => 'G']);

        for ($i = 0; $i < 10; $i++) {
            $draw = $this->engine->draw($user, '');

            foreach (DrawCard::where('draw_id', $draw->id)->get() as $card) {
                $this->assertNull($card->item?->weekly_set_id);
            }
        }
    }

    public function test_a_pilot_user_can_draw_from_the_deck_and_the_weekly_sets(): void
    {
        $user = User::create(['workos_id' => 'w8', 'email' => 'h@example.com', 'name' => 'H']);

        Subscription::create([
            'user_id' => $user->id,
            'type' => 'default',
            'stripe_id' => 'sub_test_pilot',
            'stripe_status' => 'active',
            'stripe_price' => 'price_test_pilot',
        ]);

        $user->syncPlan();

        $this->assertTrue($user->isPilot());
        $this->assertSame(25, count(Item::fullDeck()));
    }
}
