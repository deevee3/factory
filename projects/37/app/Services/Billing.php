<?php

namespace App\Services;

use App\Models\BillingPlan;
use App\Models\Team;
use App\Models\User;

/*
 * Stripe plan state, driven by Cashier's WebhookReceived event. A created
 * subscription makes the team a paid pilot; a cancelled (or expired)
 * subscription drops it back to the free demo while the audit trail stays.
 */
class Billing
{
    public function __construct(private ActionTrail $trail)
    {
    }

    /**
     * Handle one Stripe webhook payload. Returns true when a team's plan
     * changed, false when the event was not a plan event.
     */
    public function handleWebhook(array $payload): bool
    {
        $type = (string) ($payload['type'] ?? '');
        $object = (array) ($payload['data']['object'] ?? []);

        $team = $this->teamForEvent($object);

        if ($team === null) {
            return false;
        }

        if ($type === 'customer.subscription.created' || $type === 'subscription.created') {
            $this->startPilot($team, $object);

            return true;
        }

        if ($type === 'customer.subscription.deleted' || $type === 'subscription.deleted') {
            $this->endPilot($team, 'Stripe subscription cancelled');

            return true;
        }

        /*
         * Stripe retries a failed payment; only after the retry window does
         * it delete the subscription. A failed invoice records the warning so
         * the dashboard can show a billing alert before the downgrade.
         */
        if ($type === 'invoice.payment_failed') {
            $this->trail->audit(null, $team, 'billing.payment_failed', null, $team->plan, $team->plan,
                'Stripe payment failed — a pilot subscription stays active until Stripe retries and then expires it');

            return true;
        }

        return false;
    }

    public function startPilot(Team $team, array $subscription): void
    {
        $team->update([
            'plan' => 'paid_pilot',
            'stripe_customer_id' => (string) ($subscription['customer'] ?? $team->stripe_customer_id),
        ]);

        BillingPlan::create([
            'team_id' => $team->id,
            'stripe_product_id' => (string) ($subscription['products'][0] ?? $subscription['product'] ?? ''),
            'stripe_price_id' => (string) ($subscription['price']['id'] ?? $subscription['price_id'] ?? ''),
            'plan_name' => 'Team pilot',
            'status' => 'active',
            'started_at' => now(),
        ]);

        $this->trail->audit(null, $team, 'billing.plan_changed', null, 'free_demo', 'paid_pilot',
            'Team pilot subscription started for '.$team->name);
    }

    public function endPilot(Team $team, string $reason): void
    {
        $team->update(['plan' => 'free_demo']);

        $active = BillingPlan::query()
            ->where('team_id', $team->id)
            ->where('plan_name', 'Team pilot')
            ->where('status', 'active')
            ->orderBy('id')
            ->first();

        if ($active !== null) {
            $active->update(['status' => 'cancelled', 'ended_at' => now()]);
        }

        $this->trail->audit(null, $team, 'billing.plan_changed', null, 'paid_pilot', 'free_demo',
            'Team pilot ended: '.$reason.'. Audit history is retained.');
    }

    private function teamForEvent(array $object): ?Team
    {
        $customerId = (string) ($object['customer'] ?? '');

        if ($customerId !== '') {
            $team = Team::query()->where('stripe_customer_id', $customerId)->orderBy('id')->first();

            if ($team !== null) {
                return $team;
            }

            $user = User::query()->where('stripe_id', $customerId)->first();

            if ($user !== null) {
                $team = Team::firstForUser($user);

                if ($team !== null) {
                    $team->update(['stripe_customer_id' => $customerId]);

                    return $team;
                }
            }
        }

        return null;
    }
}
