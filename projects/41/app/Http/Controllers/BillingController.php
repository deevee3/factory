<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing page: the $29 Ownership Plan, current access, and checkout.
     * When Stripe keys are still placeholders the page says so instead of
     * showing broken checkout buttons — the free tracker keeps working.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('billing', [
            'user' => $user,
            'subscription' => $user->subscription('default'),
            'billingConfigured' => $this->billingConfigured(),
            'planName' => config('factory.ownership_plan.name'),
            'planAmountCents' => config('factory.ownership_plan.amount_cents'),
        ]);
    }

    /**
     * One-time Stripe Checkout for the Ownership Plan. The payment intent
     * created here is what grants paid access (webhook + success redirect).
     */
    public function pay(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', "Billing isn't set up yet: add STRIPE_KEY, STRIPE_SECRET and STRIPE_WEBHOOK_SECRET to the app's .env before checkout can run.");
        }

        return $request->user()->checkoutCharge(
            (int) config('factory.ownership_plan.amount_cents'),
            config('factory.ownership_plan.name'),
            1,
            [
                'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.cancel'),
                // The webhook grant looks this up on the payment intent.
                'metadata' => ['ownpath_user_id' => $request->user()->id],
            ],
        );
    }

    /**
     * Send the user to the Stripe billing portal (only useful if the pilot
     * is configured as a subscription).
     */
    public function portal(Request $request): RedirectResponse
    {
        if (! $request->user()->hasStripeId()) {
            return redirect()->route('billing')
                ->with('error', 'No Stripe customer for this account yet. Pay for the Ownership Plan first.');
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current billing period, if a subscription
     * exists. The Ownership Plan itself is one-off, so there is nothing to
     * cancel for it.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }

        return redirect()->route('billing')
            ->with('status', 'No recurring plan to cancel — the Ownership Plan is a one-time payment.');
    }

    /**
     * Stripe Checkout returns here after a successful payment. Access is also
     * granted by the payment_intent.succeeded webhook; this is the same grant
     * for the case where the webhook has not arrived yet.
     */
    public function checkoutSuccess(Request $request): RedirectResponse
    {
        $request->user()->update(['paid_access' => true]);

        return redirect()->route('billing')
            ->with('status', 'Payment complete. The Ownership Plan is unlocked.');
    }

    /**
     * Stripe Checkout returns here when the user backs out. paid_access stays
     * false and the Billing page offers a retry.
     */
    public function checkoutCancel(Request $request): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('error', 'Checkout cancelled. No charge was made — retry checkout when you are ready.');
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
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, 'your_')
            && ! str_contains($key, '<')
            && ! str_contains($secret, '<');
    }
}
