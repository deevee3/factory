<?php

namespace Tests\Feature;

use App\Models\LearningBillingEvent;
use App\Models\LearningSubscription;
use App\Models\LearningUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    protected function learner(): LearningUser
    {
        return LearningUser::create([
            'name' => 'Maya',
            'email' => 'maya@example.com',
            'workos_user_id' => 'workos_maya',
            'role' => 'learner',
        ]);
    }

    public function test_billing_page_says_so_when_stripe_keys_are_not_set(): void
    {
        $response = $this->actingAs($this->learner())->get('/billing');

        $response->assertOk();
        $response->assertSee("Billing isn't set up yet", false);
        $response->assertSee('Sprint Pass', false);
        $response->assertSee('$49 one-time');
        $response->assertSee('$29 per month');
    }

    public function test_subscribe_refuses_to_charge_until_stripe_is_configured(): void
    {
        $response = $this->actingAs($this->learner())->post('/billing/subscribe', [
            'plan' => 'sprint_pass',
        ]);

        $response->assertRedirect('/billing');
        $response->assertSessionHas('error');
        $this->assertSame(0, LearningSubscription::count());
    }

    public function test_buy_buttons_appear_once_stripe_keys_are_set(): void
    {
        config([
            'services.stripe.key' => 'pk_sprintloop_real',
            'services.stripe.secret' => 'sk_sprintloop_real',
        ]);

        $response = $this->actingAs($this->learner())->get('/billing');

        $response->assertOk();
        $response->assertSee('Buy Sprint Membership');
        $this->assertStringNotContainsString("Billing isn't set up yet", $response->getContent());
    }

    public function test_checkout_success_unlocks_review_access(): void
    {
        $user = $this->learner();

        $this->actingAs($user)->get('/checkout/success?plan=sprint_pass');

        $record = LearningSubscription::where('user_id', $user->id)->first();

        $this->assertNotNull($record);
        $this->assertSame('sprint_pass', $record->plan);
        $this->assertSame('active', $record->status);
        $this->assertTrue($user->refresh()->paidAccess());
    }

    public function test_stripe_webhooks_keep_the_app_billing_state_in_sync(): void
    {
        $user = $this->learner();
        $user->stripe_id = 'cus_123';
        $user->save();

        WebhookReceived::dispatch([
            'id' => 'evt_sub_created',
            'type' => 'customer.subscription.created',
            'data' => ['object' => [
                'id' => 'sub_123',
                'customer' => 'cus_123',
                'status' => 'active',
                'current_period_end' => now()->addMonth()->timestamp,
                'items' => ['data' => [['price' => ['id' => 'price_membership']]]],
            ], ],
        ]);

        $record = LearningSubscription::where('user_id', $user->id)->first();
        $this->assertSame('membership', $record->plan);
        $this->assertSame('active', $record->status);
        $this->assertTrue($record->current_period_end->isFuture());

        WebhookReceived::dispatch([
            'id' => 'evt_invoice_failed',
            'type' => 'invoice.payment_failed',
            'data' => ['object' => [
                'id' => 'in_123',
                'customer' => 'cus_123',
                'status' => 'open',
            ], ],
        ]);

        $record->refresh();
        $this->assertSame('past_due', $record->status);
        $this->assertFalse($user->refresh()->paidAccess());

        WebhookReceived::dispatch([
            'id' => 'evt_sub_deleted',
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => [
                'id' => 'sub_123',
                'customer' => 'cus_123',
                'status' => 'canceled',
            ], ],
        ]);

        $record->refresh();
        $this->assertSame('cancelled', $record->status);

        $this->assertSame(3, LearningBillingEvent::count());
    }

    public function test_a_webhook_for_an_unknown_customer_is_logged_and_ignored(): void
    {
        $this->learner();

        WebhookReceived::dispatch([
            'id' => 'evt_unknown',
            'type' => 'customer.subscription.created',
            'data' => ['object' => ['id' => 'sub_x', 'customer' => 'cus_does_not_exist', 'status' => 'active']],
        ]);

        $event = LearningBillingEvent::where('stripe_event_id', 'evt_unknown')->first();

        $this->assertNotNull($event);
        $this->assertSame('ignored', $event->status);
        $this->assertSame(0, LearningSubscription::count());
    }

    public function test_a_failing_webhook_is_retried_then_logged_without_breaking_the_app(): void
    {
        $user = $this->learner();
        $user->stripe_id = 'cus_999';
        $user->save();

        // The identity table is missing, so the mirror write throws.
        Schema::drop('learning_users');

        WebhookReceived::dispatch([
            'id' => 'evt_broken',
            'type' => 'customer.subscription.created',
            'data' => ['object' => ['id' => 'sub_999', 'customer' => 'cus_999', 'status' => 'active']],
        ]);

        $event = LearningBillingEvent::where('stripe_event_id', 'evt_broken')->first();
        $this->assertNotNull($event);
        $this->assertSame('failed', $event->status);

        $log = (string) file_get_contents(storage_path('logs/laravel.log'));
        $this->assertStringContainsString('failed on attempt 1', $log);
        $this->assertStringContainsString('failed on attempt 2', $log);
        $this->assertStringContainsString('evt_broken', $log);
    }

    public function test_cancel_stops_review_access_and_keeps_the_history(): void
    {
        $user = $this->learner();

        LearningSubscription::create([
            'user_id' => $user->id,
            'plan' => 'membership',
            'status' => 'active',
        ]);

        $this->actingAs($user)->post('/billing/cancel');

        $record = LearningSubscription::where('user_id', $user->id)->first();

        $this->assertSame('cancelled', $record->status);
        $this->assertFalse($user->refresh()->paidAccess());
    }
}
