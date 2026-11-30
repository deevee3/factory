<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Task;
use App\Models\TaskEvent;
use App\Models\User;

/**
 * HoldKeeper's own Stripe webhook handling, registered on the
 * `WebhookReceived` event Cashier dispatches for every payload
 * (Cashier keeps its own subscription records; this grants credits).
 *
 * Credits are granted only when a payment is confirmed, and the unique
 * stripe_payment_id on hold_agent_payments makes a replayed, expired, or
 * duplicate webhook a no-op that is logged instead of credited.
 */
class StripeWebhook
{
    public function handle(array $payload): void
    {
        $type = (string) ($payload['type'] ?? '');
        $object = $payload['data']['object'] ?? [];

        if ($type === '') {
            TaskEvent::record(null, null, 'stripe_webhook', 'Stripe webhook with no event type; nothing was charged.');

            return;
        }

        match ($type) {
            'checkout.session.completed' => $this->handleCheckoutSession($object),
            'customer.subscription.created',
            'customer.subscription.updated' => $this->handleSubscription($object),
            'customer.subscription.deleted' => $this->handleSubscriptionDeleted($object),
            'invoice.payment_failed' => $this->handleFailedInvoice($object),
            default => TaskEvent::record(
                null,
                null,
                'stripe_webhook',
                'Stripe event ['.$type.'] needs no credit change in HoldKeeper.'
            ),
        };
    }

    protected function handleCheckoutSession(array $object): void
    {
        $user = $this->findUser($object['customer'] ?? null);
        $plan = ($object['mode'] ?? '') === 'subscription' ? 'monthly' : 'pay_per_call';

        if (! $user) {
            TaskEvent::record(null, null, 'stripe_webhook',
                'Stripe checkout completed for a customer this app does not know; no credits granted.');

            return;
        }

        // Prefer the payment intent / subscription id so a later event for the
        // same object is recognised as a duplicate.
        $stripeId = (string) ($object['payment_intent']
            ?? $object['subscription']
            ?? $object['id']
            ?? 'cs_unknown');

        if (Payment::where('stripe_payment_id', $stripeId)->exists()) {
            TaskEvent::record(null, $user, 'stripe_webhook',
                'Stripe checkout ['.$stripeId.'] was already recorded; no credits granted twice.');

            return;
        }

        // A one-time charge is confirmed by the same event, so credits land
        // now; a subscription stays pending until subscription.created fires.
        if ($plan === 'pay_per_call') {
            Payment::record($user, $stripeId, $plan, StripeBilling::PLANS[$plan]['cents'], 'completed', 1);
            $user->update([
                'plan_status' => 'pay_per_call',
                'credits' => $user->credits + 1,
            ]);
            Task::queueFirstReadyTask($user);

            TaskEvent::record(null, $user, 'payment',
                'Stripe checkout ['.$stripeId.'] paid. 1 call credit granted.');

            return;
        }

        Payment::record($user, $stripeId, $plan, StripeBilling::PLANS[$plan]['cents'], 'pending', 0);

        TaskEvent::record(null, $user, 'stripe_webhook',
            'Stripe checkout ['.$stripeId.'] recorded for the '.$plan.' plan. Credits are granted when Stripe confirms the payment.');
    }

    protected function handleSubscription(array $object): void
    {
        $user = $this->findUser($object['customer'] ?? null);
        $status = (string) ($object['status'] ?? '');
        $stripeId = (string) ($object['id'] ?? 'sub_unknown');

        if (! $user) {
            TaskEvent::record(null, null, 'stripe_webhook',
                'Stripe subscription event for an unknown customer; no credits granted.');

            return;
        }

        if (! in_array($status, ['active', 'trialing'], true)) {
            // incomplete, incomplete_expired, canceled: no credits, but the
            // event is still logged for support.
            TaskEvent::record(null, $user, 'stripe_webhook',
                'Stripe subscription ['.$stripeId.'] is '.$status.'; no credits granted.');

            return;
        }

        if (Payment::where('stripe_payment_id', $stripeId)->exists()) {
            TaskEvent::record(null, $user, 'stripe_webhook',
                'Stripe subscription ['.$stripeId.'] was already credited; this event was ignored.');

            return;
        }

        Payment::record($user, $stripeId, 'monthly', StripeBilling::PLANS['monthly']['cents'], 'completed', 3);

        $user->update([
            'plan_status' => 'monthly',
            'credits' => $user->credits + 3,
        ]);

        // The PRD: credits granted, first queued task assigned.
        Task::queueFirstReadyTask($user);

        TaskEvent::record(null, $user, 'payment',
            'Monthly plan active. 3 call credits granted.');
    }

    protected function handleSubscriptionDeleted(array $object): void
    {
        $user = $this->findUser($object['customer'] ?? null);
        $stripeId = (string) ($object['id'] ?? 'sub_unknown');

        if (! $user) {
            TaskEvent::record(null, null, 'stripe_webhook',
                'Stripe subscription deleted for an unknown customer.');

            return;
        }

        $user->update(['plan_status' => 'cancelled']);

        TaskEvent::record(null, $user, 'payment',
            'Stripe subscription ['.$stripeId.'] cancelled. No further credits will be granted; completed outcomes stay available.');
    }

    protected function handleFailedInvoice(array $object): void
    {
        $user = $this->findUser($object['customer'] ?? null);
        $stripeId = (string) ($object['id'] ?? 'in_unknown');

        if (! $user) {
            TaskEvent::record(null, null, 'stripe_webhook',
                'Stripe invoice failed for an unknown customer.');

            return;
        }

        if (Payment::where('stripe_payment_id', $stripeId)->exists()) {
            TaskEvent::record(null, $user, 'stripe_webhook',
                'Stripe invoice ['.$stripeId.'] failure was already recorded.');

            return;
        }

        Payment::record($user, $stripeId, 'monthly', StripeBilling::PLANS['monthly']['cents'], 'failed', 0);

        TaskEvent::record(null, $user, 'payment',
            'Stripe payment ['.$stripeId.'] failed. No credits were granted — retry from the billing page.');
    }

    protected function findUser(string|array|null $customer): ?User
    {
        if (is_array($customer)) {
            $customer = $customer['id'] ?? null;
        }

        if (! $customer) {
            return null;
        }

        return User::where('stripe_id', $customer)->first();
    }
}
