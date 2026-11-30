<?php

namespace Tests\Feature;

use App\Models\Artifact;
use App\Models\Audit;
use App\Models\AuditTask;
use App\Models\ExitPlan;
use App\Models\Order;
use App\Models\Profile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    protected function user(): User
    {
        return User::create([
            'workos_id' => 'user_workos_1',
            'email' => 'ana@example.com',
            'display_name' => 'Ana',
        ]);
    }

    public function test_buying_without_stripe_configured_creates_no_order_and_names_the_missing_env_keys(): void
    {
        $response = $this->actingAs($this->user())
            ->post('/billing/buy', ['plan' => 'exit_plan']);

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('STRIPE_KEY', $response->getSession()->get('error'));
        $this->assertSame(0, Order::count());
    }

    public function test_an_unknown_plan_is_rejected(): void
    {
        $response = $this->actingAs($this->user())
            ->post('/billing/buy', ['plan' => 'monthly']);

        $response->assertSessionHasErrors('plan');
        $this->assertSame(0, Order::count());
    }

    /**
     * Stripe posts to POST /stripe/webhook (registered by Cashier). The app's
     * listener turns a completed checkout into a paid order, unlocks the exit
     * plan, and records the plan status.
     */
    public function test_a_completed_checkout_paid_order_unlocks_the_exit_plan(): void
    {
        $user = $this->user();

        $audit = Audit::create(['user_id' => $user->id, 'week_start' => '2026-11-21', 'status' => 'draft']);
        AuditTask::createForAudit($audit, 1, 'Send weekly status update to leadership', 'theater');
        $plan = ExitPlan::fromAudit($audit, $user);

        $order = Order::create([
            'user_id' => $user->id,
            'stripe_order_id' => 'cs_test_123',
            'plan' => 'exit_plan',
            'amount' => 99.00,
            'status' => 'pending',
        ]);

        WebhookReceived::dispatch([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_123',
                    'payment_status' => 'paid',
                    'metadata' => ['order_id' => (string) $order->id],
                ],
            ],
        ]);

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertTrue($plan->fresh()->isUnlocked());
        $this->assertNotNull($plan->fresh()->unlocked_at);
        $this->assertSame('exit_plan', Profile::first()->plan_status);
        $this->assertTrue($user->hasPaidPlan('exit_plan'));
    }

    public function test_a_failed_payment_leaves_the_order_pending_for_retry(): void
    {
        $user = $this->user();

        $order = Order::create([
            'user_id' => $user->id,
            'plan' => 'exit_plan',
            'amount' => 99.00,
            'status' => 'pending',
        ]);

        WebhookReceived::dispatch([
            'type' => 'payment_intent.payment_failed',
            'data' => [
                'object' => ['metadata' => ['order_id' => (string) $order->id]],
            ],
        ]);

        $this->assertSame('failed', $order->fresh()->status);
        $this->assertFalse($user->hasPaidPlan('exit_plan'));

        // Retry without Stripe configured does not charge anyone; it reports
        // the missing configuration instead.
        $response = $this->actingAs($user)->post('/billing/orders/'.$order->id.'/retry');

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('Stripe is not set up', $response->getSession()->get('error'));
    }

    public function test_a_refund_reverts_the_unlock_and_cancels_the_review_request(): void
    {
        $user = $this->user();

        $audit = Audit::create(['user_id' => $user->id, 'week_start' => '2026-11-21', 'status' => 'draft']);
        AuditTask::createForAudit($audit, 1, 'Email chain about ticket', 'theater');
        $plan = ExitPlan::fromAudit($audit, $user);
        $plan->unlock();

        $exitOrder = Order::create([
            'user_id' => $user->id,
            'plan' => 'exit_plan',
            'amount' => 99.00,
            'status' => 'paid',
        ]);

        $reviewOrder = Order::create([
            'user_id' => $user->id,
            'plan' => 'review',
            'amount' => 126.00,
            'status' => 'paid',
        ]);

        $artifact = Artifact::create([
            'user_id' => $user->id,
            'exit_plan_id' => $plan->id,
            'title' => 'One-page outcome brief',
            'status' => 'submitted',
        ]);

        $review = Review::createFor($artifact, $reviewOrder);

        WebhookReceived::dispatch([
            'type' => 'charge.refunded',
            'data' => [
                'object' => ['metadata' => ['order_id' => (string) $exitOrder->id]],
            ],
        ]);

        $this->assertSame('refunded', $exitOrder->fresh()->status);
        $this->assertSame('draft', $plan->fresh()->status);
        $this->assertNull($plan->fresh()->unlocked_at);
        $this->assertSame('pending', $review->fresh()->status);

        // Refunding the review order is what cancels the review request.
        WebhookReceived::dispatch([
            'type' => 'charge.refunded',
            'data' => [
                'object' => ['metadata' => ['order_id' => (string) $reviewOrder->id]],
            ],
        ]);

        $this->assertSame('refunded', $reviewOrder->fresh()->status);
        $this->assertSame('cancelled', $review->fresh()->status);
    }

    public function test_submitting_an_artifact_for_review_needs_a_paid_review_order(): void
    {
        $user = $this->user();

        $artifact = Artifact::create([
            'user_id' => $user->id,
            'title' => 'Decision memo',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user)->post('/artifacts/'.$artifact->id.'/review');

        $response->assertRedirect('/billing');
        $this->assertStringContainsString('paid review order', $response->getSession()->get('error'));
        $this->assertSame(0, Review::count());
        $this->assertSame('draft', $artifact->fresh()->status);

        Order::create([
            'user_id' => $user->id,
            'plan' => 'review',
            'amount' => 126.00,
            'status' => 'paid',
        ]);

        $response = $this->actingAs($user)->post('/artifacts/'.$artifact->id.'/review');

        $review = Review::first();

        $response->assertRedirect('/reviews/'.$review->id);
        $this->assertSame('submitted', $artifact->fresh()->status);
        $this->assertSame('pending', $review->status);
    }

    public function test_scheduling_a_review_requires_a_paid_order_and_stores_the_date(): void
    {
        $user = $this->user();

        $artifact = Artifact::create(['user_id' => $user->id, 'title' => 'Outcome brief', 'status' => 'submitted']);

        $review = Review::create([
            'user_id' => $user->id,
            'artifact_id' => $artifact->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->post('/reviews/'.$review->id.'/schedule', ['requested_at' => '2026-12-05']);

        $response->assertRedirect('/billing');
        $this->assertNull($review->fresh()->scheduled_at);

        Order::create([
            'user_id' => $user->id,
            'plan' => 'review',
            'amount' => 126.00,
            'status' => 'paid',
        ]);

        $this->actingAs($user)
            ->post('/reviews/'.$review->id.'/schedule', ['requested_at' => '2026-12-05'])
            ->assertRedirect();

        $this->assertSame('2026-12-05', $review->fresh()->scheduled_at->format('Y-m-d'));
    }
}
