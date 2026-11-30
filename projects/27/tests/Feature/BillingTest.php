<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Task;
use App\Models\TaskEvent;
use App\Models\User;
use App\Services\StripeBilling;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\FakeStripeBilling;
use Tests\TestCase;

class BillingTest extends TestCase
{
    private function withFakeStripe(bool $chargeFails = false): FakeStripeBilling
    {
        $fake = new FakeStripeBilling();
        $fake->chargeFails = $chargeFails;

        $this->app->instance(StripeBilling::class, $fake);

        return $fake;
    }

    public function test_the_billing_page_lists_both_plans_and_says_when_stripe_is_not_configured(): void
    {
        $user = User::factory()->create(['workos_id' => 'payer_one']);

        $response = $this->actingAs($user)->get('/billing');

        $response->assertOk();
        $response->assertSee('Pay per call');
        $response->assertSee('$5');
        $response->assertSee('Monthly plan');
        $response->assertSee('$19/mo');
        $response->assertSee("Billing isn't set up yet", false);
        $this->assertSame(0, Payment::count());
    }

    public function test_subscribing_without_stripe_keys_charges_nobody(): void
    {
        $user = User::factory()->create(['workos_id' => 'payer_no_keys']);

        $response = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'pay_per_call']);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertStringContainsString('STRIPE_KEY', session('error'));
        $this->assertSame(0, Payment::count());
        $this->assertSame(0, $user->fresh()->credits);
    }

    public function test_an_unknown_plan_is_rejected(): void
    {
        $user = User::factory()->create(['workos_id' => 'payer_bad_plan']);

        $response = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'lifetime']);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
    }

    public function test_a_pay_per_call_charge_grants_one_credit_and_queues_the_first_draft_task(): void
    {
        $this->withFakeStripe();

        $user = User::factory()->create(['workos_id' => 'payer_call']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '555-0150',
        ]);

        $agent = User::factory()->agent()->create(['workos_id' => 'agent_on_call']);

        $response = $this->actingAs($user)->post('/billing/subscribe', [
            'plan' => 'pay_per_call',
            'task_id' => $task->id,
        ]);

        $response->assertRedirect('/billing');

        $user = $user->fresh();
        $this->assertSame(0, $user->credits); // granted, then spent on the queued task
        $this->assertSame('pay_per_call', $user->plan_status);

        $payment = Payment::first();
        $this->assertSame('ch_mock_pay_per_call', $payment->stripe_payment_id);
        $this->assertSame(500, $payment->amount);
        $this->assertSame('completed', $payment->status);
        $this->assertSame(1, $payment->credits_granted);

        $this->assertSame('queued', $task->fresh()->status);
        $this->assertSame($agent->id, $task->fresh()->assigned_agent_id);
    }

    public function test_a_failed_charge_grants_no_credit_records_the_failure_and_leaves_the_task_a_draft(): void
    {
        $this->withFakeStripe(true);

        $user = User::factory()->create(['workos_id' => 'payer_failed']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Dispute the medical bill',
            'category' => 'medical',
            'provider' => 'HealthFirst',
            'phone_number' => '555-0151',
        ]);

        $response = $this->actingAs($user)->post('/billing/subscribe', [
            'plan' => 'pay_per_call',
            'task_id' => $task->id,
        ]);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');

        $payment = Payment::first();
        $this->assertSame('failed', $payment->status);
        $this->assertSame(0, $payment->credits_granted);
        $this->assertSame(0, $user->fresh()->credits);
        $this->assertSame('draft', $task->fresh()->status);

        $this->assertStringContainsString('Stripe charge failed', TaskEvent::orderBy('id', 'desc')->first()->message);
    }

    public function test_monthly_checkout_starts_stripe_and_records_a_pending_payment(): void
    {
        $this->withFakeStripe();

        $user = User::factory()->create(['workos_id' => 'payer_monthly']);

        $response = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'monthly']);

        $response->assertRedirect('/checkout/success');
        $payment = Payment::first();
        $this->assertSame('monthly', $payment->plan);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(0, $payment->credits_granted);
    }

    public function test_the_stripe_webhook_grants_three_credits_when_the_subscription_is_active(): void
    {
        $user = User::factory()->create(['workos_id' => 'sub_owner', 'stripe_id' => 'cus_real_123']);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Haggle the internet bill',
            'category' => 'internet',
            'provider' => 'WaveNet',
            'phone_number' => '555-0152',
        ]);

        User::factory()->agent()->create(['workos_id' => 'agent_sub']);

        event(new WebhookReceived([
            'type' => 'customer.subscription.created',
            'data' => [
                'object' => [
                    'id' => 'sub_active_123',
                    'object' => 'subscription',
                    'customer' => 'cus_real_123',
                    'status' => 'active',
                ],
            ],
        ]));

        $user = $user->fresh();
        $this->assertSame(2, $user->credits); // 3 granted, 1 spent queueing the task
        $this->assertSame('monthly', $user->plan_status);
        $this->assertSame(1, Payment::count());
        $this->assertSame(3, Payment::first()->credits_granted);
        $this->assertSame('queued', $task->fresh()->status);
    }

    public function test_a_replayed_webhook_for_the_same_subscription_grants_no_second_credit(): void
    {
        $user = User::factory()->create(['workos_id' => 'sub_owner_twice', 'stripe_id' => 'cus_twice']);

        $payload = [
            'type' => 'customer.subscription.created',
            'data' => ['object' => ['id' => 'sub_twice', 'customer' => 'cus_twice', 'status' => 'active']],
        ];

        event(new WebhookReceived($payload));
        event(new WebhookReceived($payload));
        event(new WebhookReceived($payload));

        $this->assertSame(3, $user->fresh()->credits);
        $this->assertSame(1, Payment::count());
        $this->assertStringContainsString('already credited', TaskEvent::orderBy('id', 'desc')->first()->message);
    }

    public function test_an_incomplete_subscription_grants_no_credits(): void
    {
        $user = User::factory()->create(['workos_id' => 'sub_incomplete', 'stripe_id' => 'cus_incomplete']);

        event(new WebhookReceived([
            'type' => 'customer.subscription.created',
            'data' => ['object' => ['id' => 'sub_incomplete', 'customer' => 'cus_incomplete', 'status' => 'incomplete']],
        ]));

        $this->assertSame(0, $user->fresh()->credits);
        $this->assertSame(0, Payment::count());
        $this->assertStringContainsString('no credits granted', TaskEvent::first()->message);
    }

    public function test_a_failed_invoice_is_logged_as_a_failed_payment_with_no_credits(): void
    {
        $user = User::factory()->create(['workos_id' => 'sub_failed', 'stripe_id' => 'cus_failed']);

        event(new WebhookReceived([
            'type' => 'invoice.payment_failed',
            'data' => ['object' => ['id' => 'in_failed_1', 'customer' => 'cus_failed']],
        ]));

        $payment = Payment::first();
        $this->assertSame('failed', $payment->status);
        $this->assertSame(0, $payment->credits_granted);
        $this->assertSame(0, $user->fresh()->credits);
    }

    public function test_a_subscription_deleted_event_marks_the_account_cancelled(): void
    {
        $user = User::factory()->create(['workos_id' => 'sub_cancel', 'stripe_id' => 'cus_cancel', 'plan_status' => 'monthly']);

        event(new WebhookReceived([
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => ['id' => 'sub_cancel', 'customer' => 'cus_cancel']],
        ]));

        $this->assertSame('cancelled', $user->fresh()->plan_status);
        $this->assertStringContainsString('No further credits', TaskEvent::first()->message);
    }

    public function test_a_webhook_for_an_unknown_customer_is_logged_and_charges_nobody(): void
    {
        event(new WebhookReceived([
            'type' => 'customer.subscription.created',
            'data' => ['object' => ['id' => 'sub_stranger', 'customer' => 'cus_stranger', 'status' => 'active']],
        ]));

        $this->assertSame(0, Payment::count());
        $this->assertSame(0, User::count());
        $this->assertStringContainsString('unknown customer', TaskEvent::first()->message);
    }

    public function test_cancelling_a_subscription_leaves_completed_outcomes_available(): void
    {
        $this->withFakeStripe();

        $user = User::factory()->create(['workos_id' => 'payer_cancel', 'plan_status' => 'monthly', 'credits' => 2]);

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Cancel the gym membership',
            'category' => 'gym',
            'provider' => 'FitLife Gym',
            'phone_number' => '555-0153',
            'status' => 'completed',
            'outcome' => 'Cancellation confirmed',
        ]);

        $response = $this->actingAs($user)->post('/billing/cancel');

        $response->assertRedirect('/billing');
        $this->assertSame('cancelled', $user->fresh()->plan_status);

        $this->actingAs($user)->get('/outcomes')->assertOk()->assertSee('Cancellation confirmed');
        $this->assertSame(2, $user->fresh()->credits);
        $this->assertSame('completed', $task->fresh()->status);
    }
}
