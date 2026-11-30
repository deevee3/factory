<?php

namespace Tests\Feature;

use App\Models\FeaturedListing;
use App\Models\Item;
use App\Models\User;
use App\Services\StripeBilling;
use Laravel\Cashier\Events\WebhookReceived;
use Laravel\Cashier\Subscription;
use Tests\TestCase;
use Tests\Support\FakeStripeBilling;

class BillingTest extends TestCase
{
    public function test_the_billing_page_shows_the_plan_and_reports_unconfigured_stripe(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/billing');

        $response->assertOk();
        $response->assertSee('$25/mo per listing');
        $response->assertSee('STRIPE_PRICE_FEATURED_LISTING');
        $response->assertSee('/stripe/webhook');
        $response->assertSee('Checkout is disabled while the Stripe keys are placeholders');
    }

    public function test_subscribe_is_refused_while_the_stripe_keys_are_placeholders(): void
    {
        $user = User::factory()->create();
        $item = Item::orderBy('id')->first();

        $response = $this->actingAs($user)->post('/billing/subscribe', ['item_id' => $item->id]);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertSame(0, FeaturedListing::count());
    }

    public function test_an_unknown_listing_cannot_be_featured(): void
    {
        $this->app->bind(StripeBilling::class, FakeStripeBilling::class);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/billing/subscribe', ['item_id' => 9999]);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertSame(0, FeaturedListing::count());
    }

    public function test_subscribing_creates_one_pending_featured_listing_per_item(): void
    {
        $this->app->bind(StripeBilling::class, FakeStripeBilling::class);

        $user = User::factory()->create();
        $item = Item::orderBy('id')->first();

        $response = $this->actingAs($user)->post('/billing/subscribe', ['item_id' => $item->id]);

        $response->assertRedirect('/billing');

        $listing = FeaturedListing::first();
        $this->assertNotNull($listing);
        $this->assertSame('pending', $listing->status);
        $this->assertSame($item->id, $listing->item_id);
        // Until Stripe confirms the payment, the listing is not featured.
        $this->assertFalse($listing->item->is_featured);
        $this->assertSame('free', $listing->fresh()->business->status);

        $subscription = Subscription::where('user_id', $user->id)->first();
        $this->assertNotNull($subscription);
        // Every featured listing gets its own subscription, named after the
        // item, which is how the Stripe webhook maps a charge back to a listing.
        $this->assertSame('featured-'.$item->id, $subscription->type);
    }

    public function test_the_featured_badge_and_story_follow_the_stripe_subscription_status(): void
    {
        $this->app->bind(StripeBilling::class, FakeStripeBilling::class);

        $user = User::factory()->create();
        $item = Item::orderBy('id')->first();

        $this->actingAs($user)->post('/billing/subscribe', ['item_id' => $item->id]);

        $listing = FeaturedListing::first();
        $subscriptionId = 'sub_mock_'.$item->id;

        $this->dispatchWebhook($user, $subscriptionId, 'customer.subscription.updated', 'active');

        $listing->refresh();
        $this->assertSame('active', $listing->status);
        $this->assertTrue($item->fresh()->is_featured);
        $this->assertNotNull($item->fresh()->featured_until);
        $this->assertSame('featured', $listing->fresh()->business->status);
        $this->assertSame('business', $user->fresh()->role);

        $landing = $this->get('/');
        $landing->assertOk();
        $this->assertStringContainsString('<span class="badge featured">', $landing->getContent());

        // A failed payment drops the placement: the app does not give away a
        // featured spot it is not being paid for.
        $this->dispatchWebhook($user, $subscriptionId, 'customer.subscription.updated', 'past_due');

        $listing->refresh();
        $this->assertSame('past_due', $listing->status);
        $this->assertFalse($item->fresh()->is_featured);
        $this->assertSame('free', $listing->fresh()->business->status);

        $landing = $this->get('/');
        $landing->assertOk();
        $this->assertStringNotContainsString('<span class="badge featured">', $landing->getContent());

        // Cancelling keeps the badge until the period end, then Stripe reports
        // the subscription deleted and the badge is gone.
        $response = $this->actingAs($user)->post('/billing/cancel', ['listing_id' => $listing->id]);
        $response->assertRedirect('/billing');

        $listing->refresh();
        $this->assertSame('cancelled_at_period_end', $listing->status);
        $this->assertNotNull($listing->featured_until);
        $this->assertTrue($item->fresh()->is_featured);

        $this->dispatchWebhook($user, $subscriptionId, 'customer.subscription.deleted', 'canceled');

        $listing->refresh();
        $this->assertSame('cancelled', $listing->status);
        $this->assertFalse($item->fresh()->is_featured);
        $this->assertSame('free', $listing->fresh()->business->status);
        $this->assertSame('free', $user->fresh()->role);

        $this->actingAs($user)->get('/business')
            ->assertOk()
            ->assertSee($item->name)
            ->assertSee('Stripe status: cancelled');
    }

    public function test_cancelling_a_listing_that_is_not_the_user_s_is_refused(): void
    {
        $this->app->bind(StripeBilling::class, FakeStripeBilling::class);

        $user = User::factory()->create();
        $item = Item::orderBy('id')->first();
        $this->actingAs($user)->post('/billing/subscribe', ['item_id' => $item->id]);

        $intruder = User::factory()->create();
        $response = $this->actingAs($intruder)->post('/billing/cancel', ['listing_id' => FeaturedListing::first()->id]);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertSame('pending', FeaturedListing::first()->fresh()->status);
    }

    public function test_checkout_endpoints_return_to_billing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/checkout/success')->assertRedirect('/billing');
        $this->actingAs($user)->get('/checkout/cancel')->assertRedirect('/billing');
    }

    private function dispatchWebhook(User $user, string $subscriptionId, string $type, string $status): void
    {
        event(new WebhookReceived([
            'id' => 'evt_mock_'.$subscriptionId,
            'type' => $type,
            'data' => [
                'object' => [
                    'id' => $subscriptionId,
                    'customer' => 'cus_mock_'.$user->id,
                    'status' => $status,
                    'current_period_end' => now()->addMonth()->getTimestamp(),
                ],
            ],
        ]));
    }
}
