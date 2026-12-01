<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\FeaturedListing;
use App\Models\Place;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueSubscription;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    protected function hostAndPlace(): array
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $place = Place::where('name', 'Cincinnati Run Club')->first();
        $host = User::create([
            'workos_user_id' => 'workos_run_club_host',
            'email' => 'hello@cincinnati-run-club.example',
            'display_name' => 'Run Club Host',
            'role' => 'venue_host',
        ]);

        // The seeder already created the venue host record (PRD seed data).
        $venue = Venue::firstOrCreate(
            ['email' => config('thirdplace.seed_venue')['email']],
            ['name' => config('thirdplace.seed_venue')['name'], 'place_id' => $place->id],
        );
        $venue->update(['host_user_id' => $host->id]);

        return [$host, $place, $venue];
    }

    protected function subscription(Venue $venue, string $status): VenueSubscription
    {
        return VenueSubscription::create([
            'venue_id' => $venue->id,
            'stripe_subscription_id' => 'sub_'.$status,
            'plan' => 'featured',
            'status' => $status,
            'price_cents' => 2500,
        ]);
    }

    protected function stripeEvent(array $payload): void
    {
        event(new WebhookReceived($payload));
    }

    public function test_featured_badge_needs_a_paid_subscription(): void
    {
        [$host, $place, $venue] = $this->hostAndPlace();

        // A venue that has not subscribed cannot show the badge, even if the
        // featured column were flipped by hand (PRD featured rule).
        $place->update(['featured' => true]);
        $this->assertFalse($place->isFeatured());

        $subscription = $this->subscription($venue, 'active');

        $this->stripeEvent([
            'id' => 'evt_active',
            'type' => 'customer.subscription.created',
            'data' => ['object' => [
                'id' => 'sub_active',
                'status' => 'active',
                'customer' => 'cus_123',
                'email' => $venue->email,
                'metadata' => ['venue_id' => $venue->id],
            ]],
        ]);

        $place->refresh();
        $this->assertTrue($place->isFeatured());
        $this->assertSame(FeaturedListing::where('place_id', $place->id)->count(), 1);
        $this->assertSame('active', $subscription->refresh()->status);
    }

    public function test_duplicate_webhook_events_are_ignored(): void
    {
        [$host, $place, $venue] = $this->hostAndPlace();

        $payload = [
            'id' => 'evt_duplicate',
            'type' => 'customer.subscription.updated',
            'data' => ['object' => [
                'id' => 'sub_dup',
                'status' => 'active',
                'email' => $venue->email,
                'metadata' => ['venue_id' => $venue->id],
            ]],
        ];

        $this->stripeEvent($payload);
        $this->stripeEvent($payload);

        $this->assertSame(1, WebhookEvent::where('stripe_event_id', 'evt_duplicate')->count());
    }

    public function test_past_due_keeps_the_badge_inside_the_grace_period_and_loses_it_after(): void
    {
        [$host, $place, $venue] = $this->hostAndPlace();

        $this->stripeEvent([
            'id' => 'evt_active_2',
            'type' => 'customer.subscription.created',
            'data' => ['object' => [
                'id' => 'sub_grace',
                'status' => 'active',
                'email' => $venue->email,
                'metadata' => ['venue_id' => $venue->id],
            ]],
        ]);

        $subscription = VenueSubscription::where('stripe_subscription_id', 'sub_grace')->first();
        $subscription->update(['status' => 'past_due']);
        $subscription->refresh();

        $place->refresh();
        $this->assertTrue($place->isFeatured(), 'PRD: a past_due venue keeps featured during the grace period.');

        // Move the subscription past the grace window stored in tpf_settings.
        $graceDays = (int) AppSetting::value('billing_grace_days', 7);
        VenueSubscription::where('id', $subscription->id)
            ->update(['updated_at' => now()->subDays($graceDays + 1)]);

        $this->assertFalse(VenueSubscription::find($subscription->id)->countsAsPaid());

        // Cancelling removes the badge and the weekly line (PRD billing).
        $this->stripeEvent([
            'id' => 'evt_cancel',
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => [
                'id' => 'sub_grace',
                'status' => 'canceled',
                'email' => $venue->email,
                'metadata' => ['venue_id' => $venue->id],
            ]],
        ]);

        $place->refresh();
        $listing = FeaturedListing::where('place_id', $place->id)->first();

        $this->assertFalse($place->isFeatured());
        $this->assertSame('inactive', $listing->status);
        $this->assertFalse($place->featured);
    }

    public function test_only_the_matching_venue_host_can_edit_a_listing(): void
    {
        [$host, $place, $venue] = $this->hostAndPlace();

        $outsider = User::create([
            'workos_user_id' => 'workos_outsider',
            'email' => 'someone-else@example.com',
            'display_name' => 'Outsider',
        ]);

        $this->actingAs($outsider)
            ->get("/venue/listings/{$place->id}")
            ->assertRedirect('/venue/dashboard');

        $this->actingAs($outsider)
            ->post("/venue/listings/{$place->id}", [
                'name' => 'Hijacked name',
                'type' => 'Run club',
                'cost' => 'Free',
                'time' => 'Tue 6:30 pm',
                'distance_miles' => 1.0,
                'recurring' => 'Weekly',
            ])
            ->assertRedirect('/venue/dashboard');

        $this->assertSame('Cincinnati Run Club', $place->refresh()->name);

        $this->actingAs($host)
            ->get("/venue/listings/{$place->id}")
            ->assertOk()
            ->assertSee('Edit listing: '.$place->name);

        $this->actingAs($host)
            ->get('/venue/dashboard')
            ->assertOk()
            ->assertSee('Venue dashboard: '.$venue->name);
    }

    public function test_invalid_listing_input_is_rejected_with_a_clear_message(): void
    {
        [$host, $place, $venue] = $this->hostAndPlace();

        $response = $this->actingAs($host)
            ->post("/venue/listings/{$place->id}", [
                'name' => 'Bad place',
                'type' => 'Disco',
                'cost' => 'ask me',
                'time' => 'whenever',
                'distance_miles' => 1.0,
                'recurring' => 'Weekly',
            ]);

        $response->assertSessionHasErrors(['type', 'cost', 'time']);
    }

    public function test_billing_page_tells_the_host_when_stripe_is_not_configured(): void
    {
        [$host, $place, $venue] = $this->hostAndPlace();

        config(['services.stripe.key' => 'pk_test_your_publishable_key']);
        config(['services.stripe.secret' => '<redacted_your_stripe_secret_key>']);

        $response = $this->actingAs($host)->get('/billing');

        $response->assertOk();
        $response->assertSee('Stripe is not configured yet');
    }

    public function test_featured_toggle_writes_a_featured_listing_only_with_an_active_subscription(): void
    {
        [$host, $place, $venue] = $this->hostAndPlace();

        $response = $this->actingAs($host)
            ->post("/venue/listings/{$place->id}", [
                'name' => 'Cincinnati Run Club',
                'type' => 'Run club',
                'cost' => 'Free',
                'time' => 'Tue 6:30 pm',
                'distance_miles' => 1.2,
                'recurring' => 'Weekly',
                'featured' => 1,
                'weekly_line' => 'Tuesday 6:30 pm, meet at the fountain.',
            ]);

        $response->assertRedirect('/venue/listings/'.$place->id);

        // PRD failure mode: "Venue toggles Featured but badge doesn't show
        // (subscription not active)".
        $response->assertSessionHas('error');

        $place->refresh();
        $this->assertFalse($place->featured);
        $this->assertFalse($place->isFeatured());
        $this->assertSame('inactive', FeaturedListing::where('place_id', $place->id)->first()->status);

        $subscription = $this->subscription($venue, 'active');

        $this->actingAs($host)
            ->post("/venue/listings/{$place->id}", [
                'name' => 'Cincinnati Run Club',
                'type' => 'Run club',
                'cost' => 'Free',
                'time' => 'Tue 6:30 pm',
                'distance_miles' => 1.2,
                'recurring' => 'Weekly',
                'featured' => 1,
                'weekly_line' => 'Tuesday 6:30 pm, meet at the fountain.',
            ])
            ->assertRedirect('/venue/dashboard');

        $place->refresh();
        $this->assertTrue($place->isFeatured());
        $this->assertSame('Tuesday 6:30 pm, meet at the fountain.', $place->weeklyLine());
        $this->assertSame($subscription->id, FeaturedListing::where('place_id', $place->id)->first()->subscription_id);
    }
}
