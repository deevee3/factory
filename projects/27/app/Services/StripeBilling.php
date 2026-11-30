<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * Stripe billing through Cashier. HoldKeeper has its own Stripe products:
 * Pay-per-call ($5 per completed call) and Monthly ($19/mo for up to 3
 * completed calls). The keys are placeholders until the app is pointed at a
 * real Stripe account, and checkout stays off until then rather than failing.
 */
class StripeBilling
{
    public const PLANS = [
        'pay_per_call' => [
            'name' => 'Pay per call',
            'price' => '$5',
            'cents' => 500,
            'credits' => 1,
            'description' => 'One human agent makes one real call, and you get the outcome in writing.',
        ],
        'monthly' => [
            'name' => 'Monthly plan',
            'price' => '$19/mo',
            'cents' => 1900,
            'credits' => 3,
            'description' => 'Up to 3 completed calls a month, with receipts and next-step checklists.',
        ],
    ];

    public function isConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, 'your_');
    }

    public function priceId(string $plan): ?string
    {
        $priceId = match ($plan) {
            'pay_per_call' => (string) config('services.stripe.price_pay_per_call'),
            'monthly' => (string) config('services.stripe.price_monthly'),
            default => '',
        };

        return $priceId !== '' && ! str_contains($priceId, 'your_') ? $priceId : null;
    }

    /**
     * Stripe Checkout for the Monthly subscription.
     *
     * @return array{redirect: RedirectResponse, stripe_subscription_id: ?string, stripe_customer_id: ?string}
     */
    public function startSubscription(User $user, string $plan): array
    {
        $checkout = $user->newSubscription('default', $this->priceId($plan))->checkout([
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
        ]);

        return [
            'redirect' => $checkout,
            'stripe_subscription_id' => null,
            'stripe_customer_id' => $user->stripe_id,
        ];
    }

    /**
     * One-time Stripe charge for a single $5 call.
     *
     * @return array{stripe_payment_id: ?string, status: string, error: ?string}
     */
    public function chargeOnce(User $user, string $plan): array
    {
        try {
            $payment = $user->charge(self::PLANS[$plan]['cents'], [
                'description' => 'HoldKeeper: one completed call',
            ]);

            return [
                'stripe_payment_id' => $payment->stripeId(),
                'status' => 'completed',
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'stripe_payment_id' => null,
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];
        }
    }

    public function cancel(User $user): void
    {
        $subscription = $user->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }
    }
}
