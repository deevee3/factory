<?php

namespace Tests\Feature;

use App\Models\BillingEvent;
use App\Models\FeaturedListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

/**
 * Stripe posts to Cashier's POST /stripe/webhook; Cashier verifies the
 * signature and then dispatches WebhookReceived. This app's own handling
 * hangs on that event, so the tests dispatch the event with the payloads
 * Stripe sends.
 */
class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function userWithStripeAccount(): User
    {
        return User::factory()->create(['stripe_id' => 'cus_test_otr']);
    }

    private function subscriptionPayload(int $listingId): array
    {
        return [
            'type' => 'customer.subscription.created',
            'data' => [
                'object' => [
                    'id' => 'sub_test_otr',
                    'object' => 'subscription',
                    'customer' => 'cus_test_otr',
                    'status' => 'active',
                    'metadata' => ['listing_id' => (string) $listingId],
                    'items' => [
                        'data' => [
                            [
                                'id' => 'si_test',
                                'quantity' => 1,
                                'price' => [
                                    'id' => 'price_business_listing',
                                    'product' => 'prod_business_listing',
                                    'unit_amount' => 2500,
                                    'recurring' => ['interval' => 'month'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_cashier_webhook_route_is_registered(): void
    {
        // The PRD says Stripe webhooks go through Cashier's existing route;
        // no app route is added for it.
        $this->assertTrue(Route::has('cashier.webhook'));
    }

    public function test_a_paid_subscription_sets_the_plan_and_activates_the_listing(): void
    {
        $user = $this->userWithStripeAccount();

        $listing = FeaturedListing::create([
            'business_name' => 'Over-the-Rhine Coffee House',
            'neighborhood' => 'Over-the-Rhine',
            'action_text' => 'Buy a cup of coffee and drink it standing.',
            'proof_type' => 'note',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'status' => 'draft',
        ]);

        event(new WebhookReceived($this->subscriptionPayload($listing->id)));

        $user->refresh();
        $listing->refresh();

        $this->assertSame('business', $user->plan);
        $this->assertSame('active', $listing->status);
        $this->assertSame('sub_test_otr', $listing->stripe_subscription_id);

        $event = BillingEvent::latest('id')->first();
        $this->assertSame('customer.subscription.created', $event->stripe_event_type);
        $this->assertSame(2500, $event->amount); // cents, per the PRD data model
        $this->assertSame('active', $event->status);
    }

    public function test_cancelling_makes_the_listing_inactive_and_the_user_free(): void
    {
        $user = $this->userWithStripeAccount();

        $listing = FeaturedListing::create([
            'business_name' => 'Over-the-Rhine Coffee House',
            'neighborhood' => 'Over-the-Rhine',
            'action_text' => 'Buy a cup of coffee and drink it standing.',
            'proof_type' => 'note',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'stripe_subscription_id' => 'sub_test_otr',
            'status' => 'active',
        ]);

        event(new WebhookReceived($this->subscriptionPayload($listing->id)));

        event(new WebhookReceived([
            'type' => 'customer.subscription.deleted',
            'data' => [
                'object' => [
                    'id' => 'sub_test_otr',
                    'customer' => 'cus_test_otr',
                    'status' => 'canceled',
                ],
            ],
        ]));

        $user->refresh();
        $listing->refresh();

        $this->assertSame('free', $user->plan);
        $this->assertSame('inactive', $listing->status);
        $this->assertSame('cancelled', BillingEvent::latest('id')->first()->status);
    }

    public function test_a_failed_payment_marks_the_listing_failed_so_billing_can_offer_a_retry(): void
    {
        $user = $this->userWithStripeAccount();

        $listing = FeaturedListing::create([
            'business_name' => 'Over-the-Rhine Coffee House',
            'neighborhood' => 'Over-the-Rhine',
            'action_text' => 'Buy a cup of coffee and drink it standing.',
            'proof_type' => 'note',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'stripe_subscription_id' => 'sub_test_otr',
            'status' => 'active',
        ]);

        event(new WebhookReceived([
            'type' => 'invoice.payment_failed',
            'data' => [
                'object' => [
                    'id' => 'in_test',
                    'customer' => 'cus_test_otr',
                    'subscription' => 'sub_test_otr',
                    'amount' => 2500,
                ],
            ],
        ]));

        $listing->refresh();

        $this->assertSame('failed', $listing->status);
        $this->assertSame('failed', BillingEvent::latest('id')->first()->status);

        // A failed listing no longer appears on the dashboard, and Billing
        // shows the failure with a retry button.
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Journal preview');
        $this->actingAs($user)->get('/billing')->assertOk()
            ->assertSee('failed', false);
    }
}
