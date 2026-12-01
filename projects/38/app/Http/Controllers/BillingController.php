<?php

namespace App\Http\Controllers;

use App\Models\BillingEvent;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing page: plan status, the Stripe subscription, the upgrade to
     * $9/mo, the Gamblers Anonymous pilot seat, and the payment history.
     * When Stripe keys are still placeholders the page says so instead of
     * showing broken checkout buttons.
     */
    public function index(Request $request, StripeBilling $billing): View
    {
        $user = $request->user();
        $subscription = $user->subscription('default');

        return view('billing', [
            'user' => $user,
            'subscription' => $subscription,
            'billingConfigured' => $billing->isConfigured(),
            'plans' => StripeBilling::PLANS,
            'events' => BillingEvent::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get(),
            'pastDue' => $subscription && $subscription->stripe_status === 'past_due',
        ]);
    }

    /**
     * Hangover Recovery: $9/mo Stripe subscription. Access is granted when
     * Stripe's webhook confirms the subscription (see AppServiceProvider).
     */
    public function subscribe(Request $request, StripeBilling $billing): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:recovery'],
        ]);

        if (! $billing->isConfigured() || ! $billing->priceId('recovery')) {
            return redirect()->route('billing')->with(
                'error',
                'Stripe is not configured for this app yet. Set STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET and STRIPE_PRICE_RECOVERY in .env, then subscribe.'
            );
        }

        $checkout = $billing->startSubscription($request->user(), 'recovery');

        BillingEvent::create([
            'user_id' => $request->user()->id,
            'stripe_event_type' => 'checkout.session.created',
            'amount' => 9.00,
            'status' => 'pending',
        ]);

        return $checkout['redirect'];
    }

    /**
     * Gamblers Anonymous pilot: a $250 one-time Stripe payment that opens a
     * pilot seat instead of a monthly subscription.
     */
    public function pilot(Request $request, StripeBilling $billing): RedirectResponse
    {
        if (! $billing->isConfigured() || ! $billing->priceId('pilot')) {
            return redirect()->route('billing')->with(
                'error',
                'Stripe is not configured for this app yet. Set STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET and STRIPE_PRICE_PILOT in .env, then pay for the pilot.'
            );
        }

        $checkout = $billing->startPilotPayment($request->user());

        BillingEvent::create([
            'user_id' => $request->user()->id,
            'stripe_event_type' => 'checkout.session.created',
            'amount' => 250.00,
            'status' => 'pending',
        ]);

        return $checkout['redirect'];
    }

    /**
     * Send the user to the Stripe billing portal to manage payment methods,
     * invoices, and plan changes. Without a Stripe customer there is nothing to
     * manage, so the user gets a message instead of a server error.
     */
    public function portal(Request $request, StripeBilling $billing): RedirectResponse
    {
        if (! $billing->isConfigured() || ! $request->user()->stripe_id) {
            return redirect()->route('billing')->with(
                'error',
                'No Stripe account is attached to this user yet. Subscribe to Hangover Recovery, or set STRIPE_KEY and STRIPE_SECRET in .env, to open the billing portal.'
            );
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current billing period. Paid features revert to
     * free when Stripe confirms the cancellation.
     */
    public function cancel(Request $request, StripeBilling $billing): RedirectResponse
    {
        $user = $request->user();
        $billing->cancel($user);

        $user->update(['plan' => 'free']);

        BillingEvent::create([
            'user_id' => $user->id,
            'stripe_event_type' => 'customer.subscription.cancelled',
            'amount' => null,
            'status' => 'cancelled',
        ]);

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Your logs stay saved; paid pages reopen on renewal.');
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe will confirm the plan.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }
}
