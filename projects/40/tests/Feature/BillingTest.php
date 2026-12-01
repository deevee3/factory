<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use CoupleFixture;
    use RefreshDatabase;

    public function test_the_billing_page_shows_free_and_the_pilot_price(): void
    {
        $this->signInCouple();

        $this->get('/billing')
            ->assertOK()
            ->assertSee('Pilot — $15/mo')
            ->assertSee("Billing isn't set up yet", false);
    }

    public function test_checkout_is_off_while_the_stripe_values_are_placeholders(): void
    {
        $this->signInCouple();

        $this->post('/billing/subscribe')
            ->assertRedirect('/billing')
            ->assertSessionHas('error');

        $this->assertSame('free', User::first()->plan);
    }

    private function billingUser(array $attributes = []): User
    {
        $user = User::create(array_merge([
            'name' => 'Maya',
            'email' => 'billing-customer@example.com',
            'role' => 'user',
            'plan' => 'free',
        ], $attributes));

        // Cashier writes stripe_id itself; assigning it here mirrors a real
        // Stripe customer created during checkout.
        $user->stripe_id = 'cus_pilot_123';
        $user->save();

        return $user;
    }

    public function test_the_app_exposes_the_stripe_webhook_endpoint(): void
    {
        // Cashier registers POST /stripe/webhook; the PRD names that endpoint.
        $paths = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => $route->uri())
            ->all();

        $this->assertContains('stripe/webhook', $paths);
    }

    public function test_a_created_subscription_moves_the_user_to_the_pilot_plan(): void
    {
        $user = $this->billingUser();

        Event::dispatch(new WebhookReceived([
            'type' => 'customer.subscription.created',
            'data' => [
                'object' => [
                    'customer' => 'cus_pilot_123',
                    'status' => 'active',
                    'current_period_end' => Carbon::parse('2026-12-31')->timestamp,
                ],
            ],
        ]));

        $user->refresh();

        $this->assertSame('pilot', $user->plan);
        $this->assertSame('active', $user->subscription_status);
        $this->assertSame('2026-12-31', $user->subscription_expires_at->toDateString());
    }

    public function test_a_failed_invoice_marks_the_subscription_past_due(): void
    {
        $user = $this->billingUser(['plan' => 'pilot', 'subscription_status' => 'active']);

        Event::dispatch(new WebhookReceived([
            'type' => 'invoice.payment_failed',
            'data' => [
                'object' => [
                    'customer' => 'cus_pilot_123',
                ],
            ],
        ]));

        $user->refresh();

        $this->assertSame('past_due', $user->subscription_status);
    }

    public function test_a_deleted_subscription_reverts_to_free(): void
    {
        $user = $this->billingUser(['plan' => 'pilot', 'subscription_status' => 'active']);

        Event::dispatch(new WebhookReceived([
            'type' => 'customer.subscription.deleted',
            'data' => [
                'object' => [
                    'customer' => 'cus_pilot_123',
                    'ended_at' => 1764576000,
                ],
            ],
        ]));

        $user->refresh();

        $this->assertSame('free', $user->plan);
        $this->assertSame('canceled', $user->subscription_status);
    }
}
