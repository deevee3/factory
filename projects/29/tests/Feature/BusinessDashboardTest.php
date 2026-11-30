<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\FeaturedListing;
use App\Models\Item;
use App\Models\User;
use Tests\TestCase;

class BusinessDashboardTest extends TestCase
{
    /**
     * A user with a business record and one claimed featured listing — the
     * state a business reaches after subscribing (see BillingTest for the
     * Stripe side).
     */
    private function withListing(): array
    {
        $user = User::factory()->create();

        $item = Item::create([
            'neighborhood_id' => 2,
            'name' => 'Clifton porch session on Gilbert Avenue',
            'location' => 'Gilbert Avenue, Clifton, Cincinnati, OH 45217',
            'why_only_works_here' => 'Neighbors on this block bring their own instruments.',
        ]);

        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Gilbert Avenue Neighbors',
            'contact_email' => $user->email,
            'status' => 'featured',
        ]);

        $listing = FeaturedListing::create([
            'item_id' => $item->id,
            'business_id' => $business->id,
            'status' => 'active',
            'featured_story' => null,
        ]);

        return [$user, $item, $listing];
    }

    public function test_the_business_dashboard_shows_the_listings_and_the_story_editor(): void
    {
        [$user, $item, $listing] = $this->withListing();

        $response = $this->actingAs($user)->get('/business');

        $response->assertOk();
        $response->assertSee('Gilbert Avenue Neighbors');
        $response->assertSee('Clifton porch session on Gilbert Avenue');
        $response->assertSee('Featured story');
    }

    public function test_the_business_dashboard_is_empty_for_a_user_with_no_business(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/business');

        $response->assertOk();
        $response->assertSee('You do not have a business record yet');
    }

    public function test_saving_a_featured_story_writes_it_to_the_listing_and_the_item(): void
    {
        [$user, $item, $listing] = $this->withListing();

        $response = $this->actingAs($user)->put(route('business.story', $listing), [
            'featured_story' => 'Every Sunday the block closes Gilbert Avenue for one hour.',
        ]);

        $response->assertRedirect('/business');

        $this->assertSame('Every Sunday the block closes Gilbert Avenue for one hour.', $listing->fresh()->featured_story);
        $this->assertSame('Every Sunday the block closes Gilbert Avenue for one hour.', $item->fresh()->featured_story);

        $landing = $this->get('/');
        $landing->assertOk();
        $this->assertStringContainsString('Every Sunday the block closes Gilbert Avenue for one hour.', $landing->getContent());
    }

    public function test_a_user_cannot_edit_another_user_s_listing(): void
    {
        [, , $listing] = $this->withListing();
        $intruder = User::factory()->create();

        $response = $this->actingAs($intruder)->put(route('business.story', $listing), [
            'featured_story' => 'Not mine.',
        ]);

        $response->assertRedirect('/business');
        $response->assertSessionHas('error');

        $this->assertNull($listing->fresh()->featured_story);
    }
}
