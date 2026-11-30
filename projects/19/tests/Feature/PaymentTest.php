<?php

namespace Tests\Feature;

use App\Models\Deliverable;
use App\Models\Payment;
use App\Models\Reviewer;
use App\Models\ReviewerAssignment;
use App\Models\ReviewerAvailability;
use App\Models\User;
use App\Models\WebhookEvent;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\FakeStripeBilling;
use Tests\Support\ReviewFixtures;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use ReviewFixtures;

    protected function withFakeStripe(): void
    {
        config([
            'services.stripe.key' => 'pk_test_51fakefakefake',
            'services.stripe.secret' => 'sk_test_51fakefakefake',
            'services.stripe.price_standard' => 'price_1HooklineStandardMock',
            'services.stripe.price_premium' => 'price_1HooklinePremiumMock',
        ]);

        $this->app->bind(\App\Services\StripeBilling::class, FakeStripeBilling::class);
    }

    public function test_placeholder_stripe_keys_keep_payment_off_and_say_so(): void
    {
        config([
            'services.stripe.key' => 'pk_test_your_stripe_publishable_key_here',
            'services.stripe.secret' => 'sk_test_your_stripe_secret_key_here',
        ]);

        $user = User::factory()->create(['workos_id' => 'user_workos_no_stripe']);

        $deliverable = Deliverable::create([
            'user_id' => $user->id,
            'title' => 'Vendor contract for the data center outage plan',
            'task_text' => 'Review the vendor contract before Lena signs it',
            'risk_level' => 'human accountable',
            'status' => 'draft',
            'paid_status' => 'unpaid',
        ]);

        $this->actingAs($user)->get('/billing')->assertSee('Stripe is not configured');

        $response = $this->actingAs($user)->post('/deliverables/'.$deliverable->id.'/pay', ['plan' => 'standard']);

        $response->assertRedirect(route('deliverables.show', $deliverable));
        $this->assertStringContainsString('STRIPE_SECRET', session('error'));
        $this->assertSame(0, Payment::where('deliverable_id', $deliverable->id)->count());
        $this->assertSame('unpaid', $deliverable->refresh()->paid_status);
    }

    public function test_paying_records_a_pending_payment_and_opens_stripe_checkout(): void
    {
        $this->withFakeStripe();

        $user = User::factory()->create(['workos_id' => 'user_workos_payer']);

        $deliverable = Deliverable::create([
            'user_id' => $user->id,
            'title' => 'Radiology scan summary for the clinic',
            'task_text' => 'Read the scan summary before the clinic ships it',
            'risk_level' => 'human review',
            'status' => 'draft',
            'paid_status' => 'unpaid',
        ]);

        $response = $this->actingAs($user)->post('/deliverables/'.$deliverable->id.'/pay', ['plan' => 'premium']);

        // Checkout is a redirect to Stripe; the paid state only arrives with
        // the webhook, so nothing is marked paid here.
        $response->assertRedirect();
        $this->assertStringContainsString('checkout.stripe.com/mock', $response->headers->get('Location'));

        $payment = Payment::where('deliverable_id', $deliverable->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(50000, $payment->amount);
        $this->assertSame('premium', $payment->plan);
        $this->assertSame('pending', $deliverable->refresh()->paid_status);
        $this->assertContains('payment_started', $deliverable->events->pluck('event_type')->all());
    }

    public function test_a_subscription_active_webhook_from_stripe_confirms_the_deliverable_and_assigns_a_reviewer(): void
    {
        [, $reviewer] = $this->reviewerUser('Webhook Reviewer');
        $user = User::factory()->create(['workos_id' => 'user_workos_webhook', 'stripe_id' => 'cus_stripe_webhook']);

        $deliverable = Deliverable::create([
            'user_id' => $user->id,
            'title' => 'Vendor contract for the data center outage plan',
            'task_text' => 'Review the vendor contract',
            'risk_level' => 'human accountable',
            'status' => 'draft',
            'paid_status' => 'pending',
        ]);

        Payment::create([
            'deliverable_id' => $deliverable->id,
            'user_id' => $user->id,
            'plan' => 'standard',
            'amount' => 15000,
            'status' => 'pending',
            'stripe_subscription_id' => 'sub_stripe_123',
        ]);

        event(new WebhookReceived([
            'id' => 'evt_stripe_active_1',
            'type' => 'customer.subscription.updated',
            'data' => [
                'object' => [
                    'id' => 'sub_stripe_123',
                    'customer' => 'cus_stripe_webhook',
                    'status' => 'active',
                ],
            ],
        ]));

        $deliverable->refresh();
        $this->assertSame('paid', $deliverable->paid_status);
        $this->assertSame('awaiting_review', $deliverable->status);
        $this->assertTrue(Reviewer::find($deliverable->assigned_reviewer_id)->active);
        $this->assertSame('paid', Payment::where('deliverable_id', $deliverable->id)->first()->status);
        $this->assertSame('paying', $user->refresh()->role());
        $this->assertContains('payment_received', $deliverable->events->pluck('event_type')->all());
        $this->assertContains('reviewer_assigned', $deliverable->events->pluck('event_type')->all());

        // Every webhook payload is recorded for the audit trail.
        $this->assertSame('customer.subscription.updated', WebhookEvent::latest()->first()->event_type);
    }

    public function test_a_failed_payment_webhook_leaves_the_deliverable_without_human_sign_off(): void
    {
        [, $reviewer] = $this->reviewerUser('Failed-flow Reviewer');
        $user = User::factory()->create(['workos_id' => 'user_workos_failed', 'stripe_id' => 'cus_stripe_failed']);

        $deliverable = Deliverable::create([
            'user_id' => $user->id,
            'title' => 'Vendor contract retry after a failed charge',
            'task_text' => 'Review the vendor contract',
            'risk_level' => 'human accountable',
            'status' => 'draft',
            'paid_status' => 'pending',
        ]);

        Payment::create([
            'deliverable_id' => $deliverable->id,
            'user_id' => $user->id,
            'plan' => 'standard',
            'amount' => 15000,
            'status' => 'pending',
            'stripe_subscription_id' => 'sub_stripe_failed',
        ]);

        event(new WebhookReceived([
            'id' => 'evt_stripe_failed_1',
            'type' => 'invoice.payment_failed',
            'data' => [
                'object' => [
                    'id' => 'in_stripe_failed',
                    'customer' => 'cus_stripe_failed',
                    'subscription' => 'sub_stripe_failed',
                    'status' => 'link_failed',
                ],
            ],
        ]));

        $deliverable->refresh();
        $this->assertSame('failed', $deliverable->paid_status);
        $this->assertSame('draft', $deliverable->status);
        $this->assertSame('failed', Payment::where('deliverable_id', $deliverable->id)->first()->status);
        $this->assertContains('payment_failed', $deliverable->events->pluck('event_type')->all());

        // No payment, no sign-off: the reviewer is told why, and nothing is
        // signed off.
        $response = $this->actingAs($reviewer->user)
            ->post('/deliverables/'.$deliverable->id.'/sign-off', ['liability_statement' => 'I am accountable for this sample deliverable.']);

        $response->assertRedirect(route('deliverables.show', $deliverable));
        $this->assertStringContainsString('only available for a paid deliverable', session('error'));
        $this->assertSame('draft', $deliverable->refresh()->status);
        $this->assertSame(0, $deliverable->reviews()->count());
    }

    public function test_a_failed_payment_can_be_retried_from_payment_history(): void
    {
        $this->withFakeStripe();

        $user = User::factory()->create(['workos_id' => 'user_workos_retry']);

        $deliverable = Deliverable::create([
            'user_id' => $user->id,
            'title' => 'Vendor contract retry',
            'task_text' => 'Review the vendor contract',
            'risk_level' => 'human accountable',
            'status' => 'draft',
            'paid_status' => 'failed',
        ]);

        $payment = Payment::create([
            'deliverable_id' => $deliverable->id,
            'user_id' => $user->id,
            'plan' => 'standard',
            'amount' => 15000,
            'status' => 'failed',
        ]);

        $this->actingAs($user)->get('/billing/history')->assertSee('Retry');

        $response = $this->actingAs($user)->post('/payments/'.$payment->id.'/retry');

        $response->assertRedirect();
        $this->assertStringContainsString('checkout.stripe.com/mock', $response->headers->get('Location'));

        $payment->refresh();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('pending', $deliverable->refresh()->paid_status);
        $this->assertContains('payment_retry', $deliverable->events->pluck('event_type')->all());
    }

    public function test_retrying_someone_else_s_payment_is_not_allowed(): void
    {
        $this->withFakeStripe();

        $owner = User::factory()->create(['workos_id' => 'user_workos_owner9']);
        $other = User::factory()->create(['workos_id' => 'user_workos_other9']);

        $deliverable = Deliverable::create([
            'user_id' => $owner->id,
            'title' => 'Vendor contract owned by someone else',
            'task_text' => 'Review the vendor contract',
            'risk_level' => 'human accountable',
        ]);

        $payment = Payment::create([
            'deliverable_id' => $deliverable->id,
            'user_id' => $owner->id,
            'plan' => 'standard',
            'amount' => 15000,
            'status' => 'failed',
        ]);

        $response = $this->actingAs($other)->post('/payments/'.$payment->id.'/retry');

        $response->assertRedirect(route('payments.history'));
        $this->assertStringContainsString('does not belong to your account', session('error'));
        $this->assertSame('failed', $payment->refresh()->status);
    }

    public function test_a_reviewer_at_capacity_is_skipped_when_a_deliverable_is_paid(): void
    {
        $busyUser = User::factory()->create(['name' => 'Busy Reviewer', 'email' => 'busy@example.com']);
        $busy = Reviewer::create([
            'user_id' => $busyUser->id,
            'name' => 'Busy Reviewer',
            'role' => 'Operations Reviewer',
            'email' => 'busy@example.com',
            'active' => true,
        ]);
        ReviewerAvailability::create(['reviewer_id' => $busy->id, 'max_deliverables' => 1, 'active_hours' => 'Mon-Fri 09:00-17:00']);

        // Fill the busy reviewer's capacity with the seeded paid deliverable.
        $seed = Deliverable::where('paid_status', 'paid')->first();
        $seed->update(['assigned_reviewer_id' => $busy->id, 'status' => 'awaiting_review']);
        ReviewerAssignment::create([
            'deliverable_id' => $seed->id,
            'reviewer_id' => $busy->id,
            'status' => 'pending',
            'assigned_at' => now(),
        ]);

        $user = User::factory()->create(['workos_id' => 'user_workos_capacity', 'stripe_id' => 'cus_stripe_capacity']);

        $deliverable = Deliverable::create([
            'user_id' => $user->id,
            'title' => 'Compliance audit summary',
            'task_text' => 'Check the compliance audit before it goes to the regulator',
            'risk_level' => 'human review',
            'status' => 'draft',
            'paid_status' => 'pending',
        ]);

        Payment::create([
            'deliverable_id' => $deliverable->id,
            'user_id' => $user->id,
            'plan' => 'standard',
            'amount' => 15000,
            'status' => 'pending',
            'stripe_subscription_id' => 'sub_stripe_capacity',
        ]);

        event(new WebhookReceived([
            'id' => 'evt_stripe_capacity_1',
            'type' => 'customer.subscription.updated',
            'data' => [
                'object' => [
                    'id' => 'sub_stripe_capacity',
                    'customer' => 'cus_stripe_capacity',
                    'status' => 'active',
                ],
            ],
        ]));

        $deliverable->refresh();
        $this->assertSame('paid', $deliverable->paid_status);
        $this->assertNotSame($busy->id, $deliverable->assigned_reviewer_id);
        $this->assertNotNull($deliverable->assigned_reviewer_id);
    }
}
