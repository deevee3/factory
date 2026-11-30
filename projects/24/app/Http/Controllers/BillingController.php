<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing page: the two plans, the current subscription status,
     * invoices, cancel, and the failed-payment state.
     *
     * When Stripe keys are still placeholders the page says so instead of
     * showing broken checkout buttons.
     */
    public function index(): View
    {
        $user = Auth::user();
        $settings = $user->syncPlan();

        return view('billing', [
            'user' => $user,
            'settings' => $settings,
            'subscription' => $user->subscription('default'),
            'billingConfigured' => $this->billingConfigured(),
            'invoices' => $this->invoices($user),
            'pricePilot' => config('services.stripe.price_pilot'),
        ]);
    }

    /**
     * Start the Pilot subscription through Stripe Checkout.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $request->validate([
            'plan' => ['required', 'string', 'in:pilot'],
        ]);

        $priceId = config('services.stripe.price_pilot');

        if (! $this->billingConfigured() || ! $priceId || str_contains($priceId, 'replace_with')) {
            return redirect()->route('billing')
                ->with('error', 'Stripe is not configured yet. Set STRIPE_SECRET and STRIPE_PRICE_PILOT in the app .env to start the Pilot plan.');
        }

        return $request->user()
            ->newSubscription('default', $priceId)
            ->checkout([
                'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.cancel'),
            ]);
    }

    /**
     * Send the user to the Stripe billing portal to manage payment
     * methods, invoices, and plan changes.
     */
    public function portal(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Stripe is not configured yet, so the billing portal is unavailable.');
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current billing period. Weekly card sets and
     * exports stop working; saved cards stay.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription('default');

        if ($subscription) {
            try {
                $subscription->cancel();
            } catch (\Throwable $e) {
                // A Stripe failure here must not break the billing page.
                return redirect()->route('billing')
                    ->with('error', 'Stripe could not cancel the subscription: '.$e->getMessage());
            }
        }

        $request->user()->syncPlan();

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Weekly card sets and exports stop once the current period ends; your saved cards stay.');
    }

    /**
     * Stripe Checkout returns here after a successful payment.
     */
    public function checkoutSuccess(): RedirectResponse
    {
        Auth::user()->syncPlan();

        return redirect()->route('billing')
            ->with('status', 'Payment complete. The Pilot plan is active: weekly card sets and exports are unlocked.');
    }

    /**
     * Stripe Checkout returns here when the user backs out.
     */
    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }

    protected function billingConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'replace_with')
            && ! str_contains($secret, 'replace_with');
    }

    /**
     * Recent Stripe invoices, when Stripe is configured. A failure to reach
     * Stripe is logged and shown as a note, never as a broken page.
     */
    protected function invoices($user): array
    {
        if (! $this->billingConfigured() || ! $user->stripe_id) {
            return [];
        }

        try {
            return $user->invoices()->all();
        } catch (\Throwable $e) {
            Log::warning('Stripe invoice lookup failed: '.$e->getMessage());

            return [];
        }
    }
}
