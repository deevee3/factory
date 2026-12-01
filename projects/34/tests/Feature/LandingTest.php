<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\KeywordRule;
use App\Models\Rule;
use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_the_landing_page_shows_the_brand_the_loop_the_rules_and_pricing(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Clear Plate');
        $response->assertSee('Sign in with Albert Pass');
        $response->assertSee('The loop, in three steps');
        $response->assertSee('Sample items');
        $response->assertSee('$9/mo');
        $response->assertSee('not a diagnosis');

        // The rule table is read from ft_rules, not hard-coded.
        $response->assertSee('ultra-processed');
        $response->assertSee('+1');
    }

    public function test_the_seed_data_ships_the_prd_rules_keywords_and_15_items(): void
    {
        $this->assertSame(6, Rule::count());
        $this->assertSame(35, KeywordRule::count());
        $this->assertSame(15, Item::count());

        $cereal = Item::where('name', 'Breakfast cereal')->first();
        $this->assertNotNull($cereal);
        $this->assertSame(['ultra-processed', 'additives', 'high sugar'], $cereal->flags());
        $this->assertSame(3, $cereal->score);
        $this->assertSame('Oats or eggs', $cereal->safer_swap);
        $this->assertSame('sample', $cereal->source_type);

        $bottle = Item::where('name', 'Plastic water bottle')->first();
        $this->assertSame(2, $bottle->score);
        $this->assertSame('watch', $bottle->band());
    }

    public function test_three_sample_items_are_listed_on_the_landing_page(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Breakfast cereal');
        $response->assertSee('Soda');
        $response->assertSee('Chips');
    }

    public function test_a_sample_item_detail_is_public(): void
    {
        $item = Item::where('name', 'Soda')->first();

        $response = $this->get('/items/'.$item->id);

        $response->assertOk();
        $response->assertSee('Soda');
        $response->assertSee('Sparkling water');
        $response->assertSee('common concern, not a diagnosis');
    }

    public function test_items_outside_the_sample_set_need_an_account(): void
    {
        $item = Item::where('name', 'Deli meat')->first();

        $response = $this->get('/items/'.$item->id);

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
    }

    public function test_guests_are_sent_to_sign_in_for_every_signed_in_page(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/billing')->assertRedirect('/login');
        $this->get('/items')->assertRedirect('/login');
        $this->get('/plans')->assertRedirect('/login');
        $this->get('/tracker')->assertRedirect('/login');
        $this->get('/history')->assertRedirect('/login');
        $this->get('/settings')->assertRedirect('/login');
    }

    public function test_the_help_page_is_public_and_carries_the_disclaimer(): void
    {
        $response = $this->get('/help');

        $response->assertOk();
        $response->assertSee('How the scoring works');
        $response->assertSee('not medical advice');
        $response->assertSee('hello@clearplate.local');
    }
}
