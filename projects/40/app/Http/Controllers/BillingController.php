<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class BillingController extends Controller
{
    /**
     * Billing page: Free, the $15/mo Pilot, the current subscription state,
     * and the checkout/cancel buttons. When Stripe keys are still
     * placeholders the page says so instead of showing broken buttons.
     */
    public function index(): View
    {
        $user = \Illuminate\Support\Facades\Auth::user();

        return view('billing', [
            'user' => $user,
            'subscription' => $user->subscription('default'),
            'billingConfigured' => $this->billingConfigured(),
        ]);
    }

    /**
     * Start a Pilot subscription through Stripe Checkout.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $priceId = (string) config('services.stripe.price_pilot');

        if (! $this->billingConfigured() || $priceId === '' || str_contains($priceId, 'replace-with')) {
            return redirect()->route('billing')
                ->with('error', 'Stripe is not configured for this app yet. Add STRIPE_SECRET and STRIPE_PRICE_PILOT to .env, then subscribe.');
        }

        try {
            return $request->user()
                ->newSubscription('default', $priceId)
                ->checkout([
                    'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => route('checkout.cancel'),
                ]);
        } catch (Throwable $e) {
            Log::error('Tether: Stripe checkout failed: '.$e->getMessage());

            return redirect()->route('billing')
                ->with('error', 'Stripe rejected the checkout request. Check the Stripe keys and the Pilot Price ID in .env, then try again.');
        }
    }

    /**
     * Send the user to the Stripe billing portal to manage payment methods
     * and invoices.
     */
    public function portal(Request $request): RedirectResponse
    {
        try {
            return $request->user()->redirectToBillingPortal(route('billing'));
        } catch (Throwable $e) {
            Log::warning('Tether: Stripe billing portal unavailable: '.$e->getMessage());

            return redirect()->route('billing')
                ->with('error', 'Stripe could not open the billing portal for this account. Try again, or contact support.');
        }
    }

    /**
     * Cancel at the end of the current billing period. Access continues until
     * the period ends (Cashier's default behaviour), then the plan reverts
     * to Free through the Stripe webhook.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Access continues until the end of the billing period.');
    }

    /**
     * Stripe Checkout returns here after a successful payment.
     */
    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Your Pilot subscription is active.');
    }

    /**
     * Stripe Checkout returns here when the user backs out.
     */
    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }

    /**
     * Billing is configured only when real Stripe keys are set. The
     * placeholders in .env.example must be replaced first.
     */
    protected function billingConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'replace-with')
            && ! str_contains($secret, 'replace-with');
    }
}
