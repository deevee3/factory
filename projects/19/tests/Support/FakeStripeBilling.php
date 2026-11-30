<?php

namespace Tests\Support;

use App\Models\User;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;

/**
 * Test double for the Stripe adapter: exercises the payment flow without any
 * network call. The app never uses this class.
 */
class FakeStripeBilling extends StripeBilling
{
    public function isConfigured(): bool
    {
        return true;
    }

    public function priceId(string $plan): ?string
    {
        return 'price_mock_'.$plan;
    }

    public function checkout(User $user, string $plan, string $successUrl, string $cancelUrl): RedirectResponse
    {
        return redirect('https://checkout.stripe.com/mock/'.$plan);
    }

    public function charge(User $user, string $plan, int $amount): string
    {
        $user->stripe_id ??= 'cus_mock_'.$plan;
        $user->save();

        return 'pi_mock_'.$plan;
    }

    public function startSubscription(User $user, string $plan): array
    {
        $user->stripe_id = 'cus_mock_'.$plan;
        $user->save();

        return [
            'redirect' => redirect('/billing'),
            'stripe_subscription_id' => 'sub_mock_'.$plan,
            'stripe_customer_id' => 'cus_mock_'.$plan,
        ];
    }

    public function cancel(User $user): void
    {
        // Deliberately does nothing: the real adapter needs live Stripe keys.
    }
}
