<?php

namespace App\Services;

use App\Models\BillingEvent;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * Stripe billing through Cashier. Dock Decision has its own Stripe products
 * and prices ($5/mo and $49/season) set in .env; the keys are placeholders
 * until the app is pointed at a real Stripe account, and checkout stays off
 * rather than failing.
 */
class StripeBilling
{
    public const PLANS = [
        'monthly' => ['label' => 'Monthly plan', 'price' => '$5/mo', 'amount' => 5.00],
        'season' => ['label' => 'Season plan', 'price' => '$49/season', 'amount' => 49.00],
    ];

    /** Stripe events this app acts on. Anything else is ignored. */
    public const HANDLED_EVENTS = [
        'customer.subscription.created',
        'customer.subscription.updated',
        'customer.subscription.deleted',
        'invoice.payment_failed',
    ];

    /**
     * Turn a Stripe webhook payload into the plan status the app reads.
     *
     * Returns false for events this app does not handle, and for a customer
     * that is not a fisherman in this app (PRD edge case: a delayed or
     * unrelated webhook must never break the billing page).
     */
    public function handleWebhook(array $payload): bool
    {
        $type = (string) ($payload['type'] ?? '');

        if (! in_array($type, self::HANDLED_EVENTS, true)) {
            return false;
        }

        $data = $payload['data']['object'] ?? [];
        $customerId = $data['customer'] ?? null;

        if (! $customerId) {
            return false;
        }

        $user = User::where('stripe_id', $customerId)->first();

        if (! $user) {
            return false;
        }

        $status = match ($type) {
            'customer.subscription.deleted' => 'cancelled',
            'invoice.payment_failed' => 'failed',
            default => match ((string) ($data['status'] ?? '')) {
                'active', 'trialing' => 'active',
                'canceled', 'incomplete_expired' => 'cancelled',
                default => 'failed',
            },
        };

        $priceId = $data['items']['data'][0]['price']['id'] ?? null;
        $plan = $priceId === config('services.stripe.price_season') ? 'season' : 'monthly';

        $amount = isset($data['items']['data'][0]['price']['unit_amount'])
            ? (float) $data['items']['data'][0]['price']['unit_amount'] / 100
            : (isset($data['amount']) ? (float) $data['amount'] / 100 : null);

        $periodEnd = $data['current_period_end'] ?? null;

        $this->applyStatus(
            $user,
            $status,
            $plan,
            $amount,
            $payload['id'] ?? null,
            $periodEnd ? date('Y-m-d H:i:s', (int) $periodEnd) : null,
            $type,
        );

        return true;
    }

    public function isConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return ! self::isPlaceholder($key) && ! self::isPlaceholder($secret);
    }

    /**
     * An app is not billing-ready until the operator puts real keys in .env.
     * Empty values, the .env.example placeholders and all-X test keys all mean
     * "not configured", so checkout is never attempted with them.
     */
    protected static function isPlaceholder(string $value): bool
    {
        return $value === ''
            || str_contains($value, 'replace_with_')
            || preg_match('/^(pk|sk)_test_X+$/', $value) === 1;
    }

    public function priceId(string $plan): ?string
    {
        $priceId = match ($plan) {
            'monthly' => (string) config('services.stripe.price_monthly'),
            'season' => (string) config('services.stripe.price_season'),
            default => '',
        };

        return $priceId !== '' && ! str_contains($priceId, 'replace_with_') ? $priceId : null;
    }

    /**
     * Start the Stripe Checkout subscription.
     *
     * @return array{redirect: RedirectResponse, stripe_customer_id: ?string}
     */
    public function startSubscription(User $user, string $plan): array
    {
        $checkout = $user->newSubscription('default', $this->priceId($plan))->checkout([
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
        ]);

        return [
            'redirect' => $checkout,
            'stripe_customer_id' => $user->stripe_id,
        ];
    }

    public function cancel(User $user): void
    {
        $subscription = $user->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }
    }

    /**
     * Record what happened to this user's plan so the app can show the last
     * known billing status even when a webhook is delayed.
     */
    public function recordEvent(User $user, string $plan, string $status, ?float $amount, ?string $stripeEventId = null, ?string $nextChargeAt = null, ?string $eventType = null): BillingEvent
    {
        // Stripe can deliver the same event twice; the history stays one row per event.
        if ($stripeEventId) {
            $existing = BillingEvent::where('stripe_event_id', $stripeEventId)
                ->where('user_id', $user->id)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        return BillingEvent::create([
            'stripe_event_id' => $stripeEventId,
            'event_type' => $eventType,
            'user_id' => $user->id,
            'plan' => $plan,
            'status' => $status,
            'amount' => $amount,
            'next_charge_at' => $nextChargeAt,
        ]);
    }

    /**
     * Apply a Stripe status to the profile: paid unlocks the features, a
     * cancelled or failed payment keeps the data and moves the account into
     * grace until the billing period ends (or 7 days after a failed charge).
     */
    public function applyStatus(User $user, string $status, string $plan, ?float $amount, ?string $stripeEventId = null, ?string $nextChargeAt = null, ?string $eventType = null): void
    {
        $profile = $user->profile;

        if ($profile) {
            $profile->update([
                'plan_status' => $status === 'active' ? 'paid' : 'grace',
                'role' => $status === 'active' ? 'paid' : ($user->role === 'admin' ? 'admin' : 'free'),
            ]);
        }

        if ($status === 'active') {
            $user->update(['role' => $user->isAdmin() ? 'admin' : 'paid']);
        }

        $this->recordEvent($user, $plan, $status, $amount, $stripeEventId, $nextChargeAt, $eventType);
    }
}
