<?php

namespace App\Http\Controllers;

use App\Models\BillingSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing page: current plan, Stripe subscription status, upgrade to Pro,
     * cancel, and payment history recorded by the Stripe webhook.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('billing', [
            'user' => $user,
            'profile' => $user->profile,
            'subscription' => $user->subscription('default'),
            'history' => $user->subscriptions()->orderBy('created_at', 'desc')->get(),
            'record' => BillingSubscription::forUser($user),
            'billingConfigured' => $this->billingConfigured(),
            'proPrice' => (string) config('services.stripe.price_pro'),
        ]);
    }

    /**
     * Upgrade to Pro ($20/mo) through Stripe Checkout.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $request->validate([
            'plan' => ['required', 'in:pro'],
        ]);

        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing is not set up yet: add STRIPE_SECRET, STRIPE_KEY and STRIPE_PRICE_PRO to .env before checkout can run.');
        }

        $priceId = (string) config('services.stripe.price_pro');

        return $request->user()
            ->newSubscription('default', $priceId)
            ->checkout([
                'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.cancel'),
            ]);
    }

    /**
     * Stripe billing portal for payment methods and invoices.
     */
    public function portal(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing is not set up yet, so there is no portal to open.');
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current billing period. Data stays; the plan
     * drops to Free once the period ends.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Pro access continues until the end of the billing period, then the plan drops to Free.');
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe will confirm the subscription through the webhook.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }

    /**
     * Billing is configured only when real Stripe keys are set; the
     * placeholders in .env.example keep checkout off instead of failing.
     */
    protected function billingConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');
        $price = (string) config('services.stripe.price_pro');

        return $key !== ''
            && $secret !== ''
            && $price !== ''
            && ! str_contains($key, 'replace_with')
            && ! str_contains($secret, 'replace_with')
            && ! str_contains($price, 'replace_with');
    }
}
