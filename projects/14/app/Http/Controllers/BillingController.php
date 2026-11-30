<?php

namespace App\Http\Controllers;

use App\Models\AccessGrant;
use App\Models\ActivityLog;
use App\Models\PlanSubscription;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(private StripeBilling $billing)
    {
    }

    /**
     * Plans, current status, and the access the user actually has. Checkout
     * stays off (with an explicit reason) while Stripe keys are placeholders.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('billing', [
            'user' => $user,
            'plans' => StripeBilling::PLANS,
            'amounts' => StripeBilling::PLAN_AMOUNTS,
            'billingConfigured' => $this->billing->isConfigured(),
            'subscription' => PlanSubscription::forUser($user),
            'cashierSubscription' => $user->subscription('default'),
            'grants' => AccessGrant::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get(),
            'canAsk' => $user->canAsk(),
        ]);
    }

    /**
     * Start Stripe Checkout: one-time for a single pick, subscription for
     * unlimited asks.
     */
    public function subscribe(Request $request): mixed
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:single,unlimited'],
        ]);

        if (! $this->billing->isConfigured()) {
            return redirect()->route('billing')->with(
                'error',
                "Billing isn't set up yet. Set STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET and this app's Stripe Price IDs (STRIPE_PRICE_SINGLE, STRIPE_PRICE_UNLIMITED) in .env, then retry."
            );
        }

        if (! $this->billing->priceId($validated['plan'])) {
            return redirect()->route('billing')->with(
                'error',
                'This app has no Stripe Price ID for the "'.$validated['plan'].' plan yet. Create the product and price in Stripe and set STRIPE_PRICE_SINGLE or STRIPE_PRICE_UNLIMITED in .env.'
            );
        }

        return $this->billing->startCheckout(Auth::user(), $validated['plan']);
    }

    /**
     * Stripe billing portal for payment methods and invoices.
     */
    public function portal(Request $request): RedirectResponse
    {
        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel: Stripe stops the subscription, and this app's plan row and
     * unlimited grants are revoked so Ask stops working.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($this->billing->isConfigured()) {
            $this->billing->cancel($user);
        }

        $subscription = PlanSubscription::forUser($user);

        if ($subscription) {
            $subscription->update(['status' => 'canceled']);
        }

        AccessGrant::where('user_id', $user->id)
            ->where('grant_type', 'unlimited')
            ->update(['status' => 'expired']);

        ActivityLog::record($user->id, 'billing:cancelled', null);

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Unlimited asks are closed.');
    }

    /**
     * Stripe Checkout lands here after a successful payment; the grant itself
     * is recorded by the Stripe webhook.
     */
    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', "Payment complete. Stripe's webhook records the access grant.");
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }
}
