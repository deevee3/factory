<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Services\LocalOnlyRule;
use Tests\TestCase;

class DirectoryTest extends TestCase
{
    public function test_the_directory_filters_items_by_the_selected_neighborhood(): void
    {
        $response = $this->get('/directory?neighborhood=eden-park');

        $response->assertOk();
        $response->assertSee('Eden Park neighborhood block party');
        $this->assertStringNotContainsString('Great American Ball Park', $response->getContent());
    }

    public function test_the_directory_shows_every_neighborhood_when_no_filter_is_set(): void
    {
        $response = $this->get('/directory');

        $response->assertOk();
        $response->assertSee('Cincinnati Reds game day at Great American Ball Park');
        $response->assertSee('Over-the-Rhine street art walk');
        $response->assertSee('Eden Park neighborhood block party');
    }

    public function test_an_unknown_neighborhood_is_rejected_with_a_message(): void
    {
        $response = $this->get('/directory?neighborhood=not-a-real-place');

        $response->assertRedirect('/directory');
        $response->assertSessionHas('error');
    }

    public function test_item_detail_shows_the_location_the_local_only_reason_and_a_maps_visit_link(): void
    {
        $item = Item::orderBy('id')->first();

        $response = $this->get(route('items.show', $item));

        $response->assertOk();
        $response->assertSee('Why it only works here');
        $response->assertSee('100 Broadway, Cincinnati, OH 45202');
        $this->assertStringContainsString('maps/search', $response->getContent());
    }

    public function test_an_item_that_does_not_pass_the_rule_is_not_listed_or_openable(): void
    {
        $item = Item::create([
            'neighborhood_id' => 1,
            'name' => 'Nationwide franchise coffee shop',
            'location' => 'Anywhere, online-only',
            'why_only_works_here' => 'It does not; it is scalable everywhere.',
        ]);

        $this->assertFalse((new LocalOnlyRule())->passes($item->ruleText()));

        $response = $this->get(route('items.show', $item));

        $response->assertRedirect('/directory');
        $response->assertSessionHas('error');

        $directory = $this->get('/directory');
        $directory->assertOk();
        $this->assertStringNotContainsString('Nationwide franchise coffee shop', $directory->getContent());
    }
}
