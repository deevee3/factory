<?php

namespace Tests\Feature;

use App\Models\Item;
use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_the_landing_page_shows_the_items_the_rule_and_the_neighborhoods(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('OnlyHere Cincinnati');
        $response->assertSee('Cincinnati Reds game day at Great American Ball Park');
        $response->assertSee('The local-only rule');
        $response->assertSee('Over-the-Rhine');
        $response->assertSee('Featured listings');
        $response->assertSee('Sign in with Albert Pass');
    }

    public function test_no_featured_badge_is_shown_without_a_stripe_subscription(): void
    {
        $this->get('/')->assertSee('No featured listings yet');
    }

    public function test_guests_are_sent_to_sign_in_for_every_private_page(): void
    {
        foreach (['/dashboard', '/billing', '/saved', '/business', '/listings/new', '/settings'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_visitors_can_read_the_directory_and_an_item_without_signing_in(): void
    {
        $item = Item::orderBy('id')->first();

        $this->get('/directory')->assertOk();
        $this->get(route('items.show', $item))->assertOk();
    }
}
