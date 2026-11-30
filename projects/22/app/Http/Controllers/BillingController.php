<?php

namespace App\Http\Controllers;

use App\Models\BillingEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing page: subscription status, the business subscription, the
     * optional $5 Cincinnati pack, the Stripe portal link, and the
     * Stripe events this app has received.
     */
    public function index(): View
    {
        $user = Auth::user();
        $subscription = $user->subscription('default');

        return view('billing', [
            'user' => $user,
            'subscription' => $subscription,
            'billingConfigured' => $this->billingConfigured(),
            'planLabel' => $this->planLabel($subscription),
            'events' => BillingEvent::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get(),
        ]);
    }

    /**
     * Start the $25/mo Business Featured Listing subscription.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing isn\'t set up yet: Stripe keys are placeholders. Add this app\'s Stripe secret and the Business Featured Listing price ID to .env.');
        }

        return $request->user()
            ->newSubscription('default', config('services.stripe.price_business_listing'))
            ->checkout([
                'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.cancel'),
            ]);
    }

    /**
     * One-time Stripe Checkout for the $5 Cincinnati 30-action pack.
     */
    public function buyPack(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing isn\'t set up yet: Stripe keys are placeholders. Add this app\'s Stripe secret and the Cincinnati Pack price ID to .env.');
        }

        return $request->user()->checkout(
            [config('services.stripe.price_cincinnati_pack') => 1],
            [
                'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.cancel'),
                'metadata' => ['pack' => 'CINCINNATI30'],
            ],
        );
    }

    /**
     * Manage payment methods and invoices in the Stripe portal.
     */
    public function portal(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing isn\'t set up yet, so there is no subscription to manage.');
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current period. The featured listing goes
     * inactive with the subscription (see the Stripe webhook handler).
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

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe will confirm the subscription here.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }

    private function planLabel($subscription): string
    {
        if ($subscription && $subscription->active()) {
            return 'active';
        }

        $latest = BillingEvent::where('user_id', auth()->id())
            ->where('status', 'failed')
            ->latest()
            ->first();

        return $latest ? 'failed' : 'inactive';
    }
}
