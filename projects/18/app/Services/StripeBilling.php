<?php

namespace App\Services;

use App\Models\BillingRecord;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * Stripe billing through Cashier. Quiet Den has its OWN Stripe product and
 * price — the Host room plan at $9/mo per room (STRIPE_PRICE_HOST_ROOM). Keys
 * are placeholders until the app is pointed at a real Stripe account, and
 * checkout stays off until then rather than failing.
 */
class StripeBilling
{
    public const PLANS = [
        'host_room' => ['label' => 'Host room', 'price' => '$9/mo', 'access' => 'Create and manage your own private room'],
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
        $priceId = $plan === 'host_room'
            ? (string) config('services.stripe.price_host_room')
            : '';

        return $priceId !== '' && ! str_contains($priceId, 'your_') ? $priceId : null;
    }

    /**
     * Start Stripe Checkout for the plan. Cashier's webhook fills in the real
     * subscription id when Stripe confirms the payment.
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

    public function cancel(User $user): void
    {
        $subscription = $user->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }
    }

    /**
     * Is this user a paying host? Either Cashier has an active subscription for
     * them, or one of the rooms they host has an active billing record (the
     * status Stripe's webhook writes into den_rooms_billing).
     */
    public function isPaidHost(User $user): bool
    {
        $subscription = $user->subscription('default');

        if ($subscription && in_array($subscription->stripe_status, ['active', 'trialing'], true)) {
            return true;
        }

        return BillingRecord::where('status', 'active')
            ->whereIn('room_id', $user->hostedRooms()->pluck('id'))
            ->exists();
    }
}
