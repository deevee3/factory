<?php

namespace Tests\Feature;

use App\Models\AppSubscription;
use App\Models\BillingPlan;
use App\Models\Page;
use App\Models\StripeEvent;
use App\Models\User;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_plans_are_seeded_from_the_prd(): void
    {
        $names = BillingPlan::all()->pluck('name', 'price_cents')->all();

        $this->assertSame([0 => 'Free', 4900 => 'Template', 29900 => 'Build'], $names);
    }

    public function test_subscribe_is_honest_when_stripe_is_not_configured(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
        $plan = BillingPlan::where('name', 'Build')->first();

        $this->actingAs($user)->post('/billing/subscribe', ['plan' => $plan->id])
            ->assertRedirect(route('billing'))
            ->assertSessionHas('error');
    }

    public function test_subscribe_rejects_a_plan_that_does_not_exist(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);

        $this->actingAs($user)->post('/billing/subscribe', ['plan' => 999])
            ->assertRedirect(route('billing'))
            ->assertSessionHas('error');
    }

    public function test_stripe_webhook_records_the_event_and_unlocks_the_plan(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
        $plan = BillingPlan::where('name', 'Build')->first();

        WebhookReceived::dispatch([
            'id' => 'evt_123',
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id' => 'cs_123',
                'payment_intent' => 'pi_123',
                'metadata' => ['user_id' => $user->id, 'plan_id' => $plan->id],
            ]],
        ]);

        $this->assertSame('checkout.session.completed', StripeEvent::first()->event_type);

        $subscription = AppSubscription::where('user_id', $user->id)->first();
        $this->assertSame('active', $subscription->status);
        $this->assertSame('pi_123', $subscription->stripe_payment_id);
        $this->assertSame('Build', $user->refresh()->planName());
        $this->assertTrue($user->isPaid());
    }

    public function test_a_failed_payment_keeps_the_user_on_free_features(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
        $plan = BillingPlan::where('name', 'Build')->first();

        WebhookReceived::dispatch([
            'id' => 'evt_fail',
            'type' => 'payment_intent.payment_failed',
            'data' => ['object' => ['id' => 'pi_fail', 'metadata' => ['user_id' => $user->id, 'plan_id' => $plan->id]]],
        ]);

        $this->assertFalse($user->isPaid());
        $this->assertSame('failed', AppSubscription::where('user_id', $user->id)->first()->status);
    }

    public function test_billing_links_the_stripe_invoice_for_a_paid_user(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
        config(['services.stripe.key' => 'pk_test_placeholder']);

        AppSubscription::create([
            'user_id' => $user->id,
            'plan_id' => 3,
            'status' => 'active',
            'stripe_payment_id' => 'pi_123',
        ]);

        $this->actingAs($user)->get('/billing')
            ->assertOk()
            ->assertSee('dashboard.stripe.com/test/payments/pi_123', false);
    }

    public function test_cancel_strips_paid_features_but_keeps_published_pages(): void
    {
        $user = User::create(['name' => 'Maya', 'email' => 'maya@example.com']);
        $plan = BillingPlan::where('name', 'Build')->first();

        WebhookReceived::dispatch([
            'id' => 'evt_ok',
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => 'cs_1', 'payment_intent' => 'pi_1', 'metadata' => ['user_id' => $user->id, 'plan_id' => $plan->id]]],
        ]);

        $page = Page::create([
            'user_id' => $user->id, 'title' => 'Plain page', 'slug' => 'plain-page',
            'status' => 'published', 'published_at' => now(),
        ]);

        $this->actingAs($user)->post('/billing/cancel')->assertRedirect(route('billing'));

        $this->assertFalse($user->isPaid());
        $this->get('/p/plain-page')->assertOk();
    }
}
