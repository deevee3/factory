<?php

namespace App\Http\Controllers;

use App\Models\PlanState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing page: the Free and Pilot plan cards, subscription status, the
     * portal link, and invoice history. With placeholder Stripe keys the page
     * says what is missing instead of showing broken buttons.
     */
    public function index(): View
    {
        $user = Auth::user();
        $billingConfigured = $this->billingConfigured();
        $invoices = [];

        if ($billingConfigured && $user->hasStripeId()) {
            try {
                $invoices = $user->invoices();
            } catch (\Throwable $e) {
                $invoices = [];
            }
        }

        return view('billing', [
            'user' => $user,
            'plan' => $user->plan(),
            'subscription' => $user->subscription('default'),
            'billingConfigured' => $billingConfigured,
            'invoices' => $invoices,
            'pilotPrice' => config('services.stripe.price_pilot'),
        ]);
    }

    /**
     * Subscribe to Pilot ($49/mo per seat) through Stripe Checkout.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Stripe is not configured yet. Set STRIPE_KEY, STRIPE_SECRET and STRIPE_PRICE_PILOT (this app\'s Pilot price) in .env, then subscribe.');
        }

        $priceId = (string) config('services.stripe.price_pilot');

        if ($priceId === '' || str_contains($priceId, 'replace_with_')) {
            return redirect()->route('billing')
                ->with('error', 'STRIPE_PRICE_PILOT is not set. Create the SignalTeardown Pilot product ($49/mo) in Stripe and paste its Price ID into .env.');
        }

        $request->user()->plan()->update([
            'plan' => 'Pilot',
            'status' => 'pending',
        ]);

        return $request->user()
            ->newSubscription('default', $priceId)
            ->checkout([
                'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.cancel'),
            ]);
    }

    /**
     * Stripe's billing portal: update payment method, invoices, plan changes.
     */
    public function portal(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured() || ! $request->user()->hasStripeId()) {
            return redirect()->route('billing')
                ->with('error', 'There is no Stripe customer for this account yet. Subscribe to Pilot first, which creates the Stripe customer and its payment method.');
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel the Pilot subscription; the webhook drops the app back to Free.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription('default');

        if (! $subscription) {
            return redirect()->route('billing')
                ->with('error', 'There is no active subscription to cancel — this account is already on Free.');
        }

        $subscription->cancel();

        $request->user()->plan()->update([
            'plan' => 'Free',
            'status' => 'cancelled',
        ]);

        return redirect()->route('billing')
            ->with('status', 'Pilot subscription cancelled. Access continues until the end of the billing period, then the account returns to Free.');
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
        Auth::user()->plan()->update(['plan' => 'Free', 'status' => 'free']);

        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }

    /**
     * Billing is configured only when real Stripe keys are set; the
     * placeholders in .env.example must be replaced first.
     */
    protected function billingConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'replace_with_')
            && ! str_contains($secret, 'replace_with_');
    }
}
