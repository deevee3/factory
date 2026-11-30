<?php

namespace App\Http\Controllers;

use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing page: plans, current plan, billing history, portal link.
     * When Stripe keys are still placeholders, the page says so instead of
     * showing broken checkout buttons.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $billing = new StripeBilling();

        return view('billing', [
            'user' => $user,
            'profile' => $user->profile,
            'subscription' => $user->subscription('default'),
            'billingConfigured' => $billing->isConfigured(),
            'plans' => StripeBilling::PLANS,
            'events' => $user->billingEvents()->latest('created_at')->get(),
            'paidUntil' => $user->profile?->paidUntil(),
        ]);
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:monthly,season'],
        ]);

        $billing = new StripeBilling();
        $user = $request->user();

        if (! $billing->isConfigured() || ! $billing->priceId($validated['plan'])) {
            return redirect()->route('billing')->with(
                'error',
                "Billing isn't set up yet. Add STRIPE_KEY, STRIPE_SECRET and the Stripe Price IDs (STRIPE_PRICE_MONTHLY, STRIPE_PRICE_SEASON) to .env, then subscribe."
            );
        }

        $result = $billing->startSubscription($user, $validated['plan']);

        // Stripe confirms the payment in its webhook; until then the app shows
        // the last known status (PRD edge case "Stripe webhook delay").
        $billing->recordEvent(
            $user,
            $validated['plan'],
            'pending',
            StripeBilling::PLANS[$validated['plan']]['amount'],
        );

        return $result['redirect'];
    }

    public function portal(Request $request): RedirectResponse
    {
        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current billing period: the trips stay, paid
     * features stay on until the period ends, then they switch off.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $user = $request->user();
        $billing = new StripeBilling();
        $subscription = $user->subscription('default');
        $lastPlan = $user->billingEvents()->latest('created_at')->first()?->plan ?? 'monthly';

        if (! $subscription) {
            return redirect()->route('billing')->with('error', 'There is no subscription to cancel.');
        }

        $endsAt = $subscription->ends_at;

        $billing->cancel($user);

        // Data stays; paid features run until the billing period ends.
        $profile = $user->profile;

        if ($profile) {
            $profile->update(['plan_status' => 'grace']);
        }

        $billing->recordEvent(
            $user,
            $lastPlan,
            'cancelled',
            null,
            null,
            $endsAt ? $endsAt->format('Y-m-d H:i:s') : null,
        );

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Your trips and recommendations stay; paid features run until the end of the billing period.');
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe will confirm the subscription in its webhook.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }
}
