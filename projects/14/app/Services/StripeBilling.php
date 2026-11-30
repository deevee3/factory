<?php

namespace App\Services;

use App\Models\AccessGrant;
use App\Models\ActivityLog;
use App\Models\InvoiceRecord;
use App\Models\PlanSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * This app's Stripe wiring: its own products, its own prices, its own webhook
 * secret. Keys in .env are placeholders until the app is pointed at a real
 * Stripe account, and checkout stays off rather than failing when they are not
 * set. Stripe's webhook (POST /stripe/webhook, handled by Cashier) drives the
 * app's own billing rows through recordStripeEvent().
 */
class StripeBilling
{
    public const PLANS = [
        'single' => 'One confident pick',
        'unlimited' => 'Unlimited asks',
    ];

    // Cents, matching the PRD pricing: $5 per pick, $15/mo unlimited.
    public const PLAN_AMOUNTS = [
        'single' => 500,
        'unlimited' => 1500,
    ];

    public function isConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, 'your_')
            && ! str_contains($key, 'replace_with');
    }

    public function priceId(string $plan): ?string
    {
        $priceId = match ($plan) {
            'single' => (string) config('services.stripe.price_single'),
            'unlimited' => (string) config('services.stripe.price_unlimited'),
            default => '',
        };

        return $priceId !== '' && ! str_contains($priceId, 'replace_with') ? $priceId : null;
    }

    /**
     * One-time Checkout for a single pick, or a Checkout subscription for
     * unlimited asks. Cashier's webhook records the grant.
     */
    public function startCheckout(User $user, string $plan)
    {
        $sessionOptions = [
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
        ];

        if ($plan === 'unlimited') {
            return $user->newSubscription('default', $this->priceId($plan))->checkout($sessionOptions);
        }

        return $user->checkout($this->priceId($plan), $sessionOptions);
    }

    public function cancel(User $user): void
    {
        $subscription = $user->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }
    }

    /**
     * Keep the app's billing rows in step with Stripe. A failure here is
     * logged and never breaks the webhook response.
     */
    public function recordStripeEvent(array $payload): void
    {
        $type = (string) ($payload['type'] ?? '');
        $object = $payload['data']['object'] ?? [];

        try {
            match ($type) {
                'customer.subscription.created',
                'customer.subscription.updated',
                'customer.subscription.deleted' => $this->recordSubscription($type, (array) $object),
                'payment_intent.succeeded' => $this->recordPayment((array) $object),
                'invoice.paid' => $this->recordInvoice((array) $object),
                default => null,
            };
        } catch (\Throwable $e) {
            Log::error('One Confident Pick: Stripe webhook handling failed: '.$e->getMessage());
        }
    }

    private function recordSubscription(string $type, array $object): void
    {
        $user = User::where('stripe_id', $object['customer'] ?? null)->first();

        if (! $user) {
            return;
        }

        $status = $type === 'customer.subscription.deleted'
            ? 'canceled'
            : (in_array($object['status'] ?? '', ['active', 'trialing'], true) ? 'active' : 'pending');

        $subscription = PlanSubscription::firstOrCreate(
            [
                'user_id' => $user->id,
                'stripe_subscription_id' => $object['id'] ?? null,
            ],
            [
                'plan' => 'unlimited',
                'status' => $status,
                'stripe_customer_id' => $object['customer'] ?? null,
            ],
        );

        $subscription->update(['status' => $status]);

        if ($status === 'active') {
            AccessGrant::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'stripe_payment_id' => $object['id'] ?? null,
                    'grant_type' => 'unlimited',
                ],
                [
                    'amount' => self::PLAN_AMOUNTS['unlimited'],
                    'status' => 'active',
                    'expires_at' => null,
                ],
            );
        } else {
            AccessGrant::where('user_id', $user->id)
                ->where('grant_type', 'unlimited')
                ->update(['status' => 'expired']);
        }

        ActivityLog::record($user->id, 'billing:subscription_'.$status, null);
    }

    private function recordPayment(array $object): void
    {
        $user = User::where('stripe_id', $object['customer'] ?? null)->first();

        if (! $user) {
            return;
        }

        AccessGrant::create([
            'user_id' => $user->id,
            'grant_type' => 'single',
            'amount' => (int) ($object['amount'] ?? self::PLAN_AMOUNTS['single']),
            'stripe_payment_id' => $object['id'] ?? null,
            'status' => 'active',
            // The curator answers within 24 hours (PRD); the credit does not
            // have to last longer than that promise.
            'expires_at' => now()->addDay(),
        ]);

        InvoiceRecord::create([
            'user_id' => $user->id,
            'stripe_invoice_id' => $object['id'] ?? null,
            'amount' => (int) ($object['amount'] ?? self::PLAN_AMOUNTS['single']),
            'status' => 'paid',
        ]);

        ActivityLog::record($user->id, 'billing:grant_single_ask', null);
    }

    private function recordInvoice(array $object): void
    {
        $user = User::where('stripe_id', $object['customer'] ?? null)->first();

        if (! $user) {
            return;
        }

        InvoiceRecord::create([
            'user_id' => $user->id,
            'stripe_invoice_id' => $object['number'] ?? ($object['id'] ?? null),
            'amount' => (int) ($object['amount'] ?? 0),
            'status' => 'paid',
        ]);
    }
}
