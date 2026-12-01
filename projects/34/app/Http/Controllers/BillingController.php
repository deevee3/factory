<?php

namespace App\Http\Controllers;

use App\Models\AppSubscription;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing page: plans, the app-side subscription record, and the Stripe
     * portal. When Stripe keys are still placeholders the page says so
     * instead of showing broken checkout buttons.
     */
    public function index(Request $request, StripeBilling $billing): View
    {
        $user = $request->user();

        return view('billing', [
            'user' => $user,
            'subscription' => $user->subscription('default'),
            'billingConfigured' => $billing->isConfigured(),
            'appSubscriptions' => AppSubscription::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get(),
        ]);
    }

    /**
     * Subscribe to the Pilot plan ($9/mo) through Stripe Checkout. The
     * ft_subscriptions row starts as 'pending'; Stripe's webhook makes it
     * 'active' and unlocks the paid features.
     */
    public function subscribe(Request $request, StripeBilling $billing): RedirectResponse
    {
        $user = $request->user();

        if (! $billing->isConfigured() || ! $billing->priceId()) {
            return redirect()->route('billing')
                ->with('error', "Billing isn't set up yet. Set STRIPE_KEY, STRIPE_SECRET, and STRIPE_PRICE_PILOT in .env, then upgrade.");
        }

        $checkout = $billing->startSubscription($user);

        AppSubscription::create([
            'user_id' => $user->id,
            'stripe_subscription_id' => $checkout['stripe_subscription_id'],
            'stripe_customer_id' => $checkout['stripe_customer_id'],
            'plan' => 'pilot',
            'status' => 'pending',
            'price_cents' => 900,
            'started_at' => now(),
        ]);

        return $checkout['redirect'];
    }

    /**
     * Cancel: Cashier cancels the Stripe subscription, the webhook records
     * 'cancelled', and the account drops back to the free plan. Existing data
     * stays available for review.
     */
    public function cancel(Request $request, StripeBilling $billing): RedirectResponse
    {
        $user = $request->user();

        $billing->cancel($user);

        AppSubscription::where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->update([
                'status' => 'cancelled',
                'ended_at' => now(),
            ]);

        $user->update(['plan_status' => 'free']);

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Your saved items and logs stay available for review; the free limits apply again.');
    }

    public function portal(Request $request): RedirectResponse
    {
        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe will confirm the subscription.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }
}
