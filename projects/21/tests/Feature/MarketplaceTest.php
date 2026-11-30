<?php

namespace Tests\Feature;

use App\Models\Artifact;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    public function test_listings_show_creator_price_score_and_badge(): void
    {
        $response = $this->get('/marketplace');

        $response->assertStatus(200);
        $response->assertSee('Glenride camel mark');
        $response->assertSee('$150');
        $response->assertSee('Human-made premium');
    }

    public function test_listings_can_be_filtered_by_badge_and_price(): void
    {
        $this->get('/marketplace?badge=Human-made+premium&max_price=200')
            ->assertSee('Glenride camel mark');

        $this->get('/marketplace?max_price=1')
            ->assertDontSee('Glenride camel mark');

        $this->get('/marketplace?badge=Not+enough+proof')
            ->assertDontSee('Glenride camel mark');
    }

    public function test_an_artifact_page_is_public_and_shows_the_stored_score(): void
    {
        $artifact = Artifact::where('title', 'Glenride camel mark')->firstOrFail();

        $response = $this->get('/artifacts/'.$artifact->id);

        $response->assertStatus(200);
        $response->assertSee('Provenance packet');
        $response->assertSee('Human-made premium');
    }
}
