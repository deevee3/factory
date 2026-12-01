<?php

namespace App\Http\Controllers;

use App\Services\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController
{
    public function __construct(private Workspace $workspace)
    {
    }

    /*
     * Billing page: the team's plan, Stripe Checkout for the $99/mo pilot,
     * the plan history, and the Stripe billing portal / invoices when the
     * app's Stripe keys are configured.
     */
    public function index(Request $request): View
    {
        $team = $this->workspace->current($request);
        $user = $request->user();

        return view('billing', [
            'user' => $user,
            'team' => $team,
            'teams' => $user->teams(),
            'subscription' => $this->billingConfigured() ? $user->subscription('default') : null,
            'billingPlans' => $team->billingPlans()->orderBy('id', 'desc')->get(),
            'billingConfigured' => $this->billingConfigured(),
            'pilotPriceId' => (string) config('services.stripe.price_pilot'),
        ]);
    }

    /*
     * Start the pilot subscription through Stripe Checkout.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing is not configured yet. Set STRIPE_SECRET and STRIPE_PRICE_PILOT in .env, then try checkout again.');
        }

        $priceId = (string) config('services.stripe.price_pilot');

        if ($priceId === '' || str_contains($priceId, 'your_')) {
            return redirect()->route('billing')
                ->with('error', 'The Team pilot price is not set. Create the $99/mo product in Stripe and put its Price ID in STRIPE_PRICE_PILOT.');
        }

        return $request->user()
            ->newSubscription('default', $priceId)
            ->checkout([
                'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.cancel'),
            ]);
    }

    /*
     * Stripe billing portal: change plan, update payment method, see invoices.
     */
    public function portal(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing is not configured yet, so there is no Stripe portal to open.');
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /*
     * Cancel the subscription. Cashier talks to Stripe; the webhook listener
     * in AppServiceProvider then drops the team back to the free demo plan
     * and keeps the audit history.
     */
    public function cancel(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing is not configured yet, so there is no subscription to cancel.');
        }

        $subscription = $request->user()->subscription('default');

        if ($subscription === null) {
            return redirect()->route('billing')
                ->with('error', 'This account has no Stripe subscription to cancel.');
        }

        $subscription->cancel();

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Paid features stay on until the billing period ends, then the team moves to the free demo plan.');
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe will confirm the pilot subscription through the webhook.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }

    /*
     * Billing is configured only when real Stripe keys are set; the
     * placeholders in .env.example are not real keys.
     */
    protected function billingConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, '<');
    }
}
