<?php

namespace App\Providers;

use App\Models\BillingEvent;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Events\WebhookReceived;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Cashier handles POST /stripe/webhook itself and verifies the Stripe
     * signature (VerifyWebhookSignature middleware) before anything here runs.
     * This listener is Hangover Ledger's own handling of the same payload: it
     * sets hangover_users.plan and writes an audit row to hangover_billing_events
     * for every subscription lifecycle change, so paid pages unlock and lock
     * from Stripe's state.
     */
    public function boot(): void
    {
        Event::listen(WebhookReceived::class, function (WebhookReceived $event): void {
            $type = $event->payload['type'] ?? '';
            $data = $event->payload['data']['object'] ?? [];

            $stripeCustomerId = $data['customer'] ?? null;

            if (! $stripeCustomerId) {
                return;
            }

            // Every billing change is scoped to the user Stripe knows about.
            $user = User::where('stripe_id', $stripeCustomerId)->first();

            if (! $user) {
                return;
            }

            match ($type) {
                'customer.subscription.created',
                'customer.subscription.updated' => $this->applySubscription($user, $data, $type),

                'customer.subscription.deleted' => $this->applyCancellation($user, $data),

                'invoice.payment_failed' => $this->applyFailedPayment($user, $data),

                'checkout.session.completed' => $this->applyPilotPayment($user, $data),

                default => null,
            };
        });
    }

    /**
     * An active subscription unlocks the paid pages; a past-due one locks them
     * and the billing page shows the retry.
     */
    protected function applySubscription(User $user, array $data, string $type): void
    {
        $status = match ($data['status'] ?? '') {
            'active', 'trialing' => 'active',
            'canceled', 'incomplete_expired' => 'cancelled',
            default => 'past_due',
        };

        $user->update(['plan' => $status === 'active' ? 'recovery' : 'free']);

        BillingEvent::create([
            'user_id' => $user->id,
            'stripe_event_type' => $type,
            'amount' => $this->amountFromSubscription($data),
            'status' => $status,
        ]);
    }

    protected function applyCancellation(User $user, array $data): void
    {
        $user->update(['plan' => 'free']);

        BillingEvent::create([
            'user_id' => $user->id,
            'stripe_event_type' => 'customer.subscription.deleted',
            'amount' => $this->amountFromSubscription($data),
            'status' => 'cancelled',
        ]);
    }

    protected function applyFailedPayment(User $user, array $data): void
    {
        $user->update(['plan' => 'free']);

        BillingEvent::create([
            'user_id' => $user->id,
            'stripe_event_type' => 'invoice.payment_failed',
            'amount' => null,
            'status' => 'past_due',
        ]);
    }

    /**
     * A one-time Stripe payment (the $250 Gamblers Anonymous pilot) opens a
     * pilot seat without a monthly subscription.
     */
    protected function applyPilotPayment(User $user, array $data): void
    {
        if (($data['mode'] ?? '') !== 'payment') {
            return;
        }

        $user->update([
            'plan' => 'pilot',
            'pilot_org_id' => $data['metadata']['pilot_org'] ?? 'gamblers_anonymous',
        ]);

        BillingEvent::create([
            'user_id' => $user->id,
            'stripe_event_type' => 'checkout.session.completed',
            'amount' => isset($data['amount']) ? (float) $data['amount'] / 100 : 250.00,
            'status' => 'pilot_paid',
        ]);
    }

    /**
     * Stripe reports subscription amounts in cents.
     */
    protected function amountFromSubscription(array $data): ?float
    {
        $cents = $data['items']['data'][0]['unit_amount']
            ?? $data['amount']
            ?? null;

        return $cents === null ? null : (float) $cents / 100;
    }
}
