<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\FeaturedListing;
use App\Models\Place;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing page: plan, Stripe status, next invoice, cancel/renew buttons.
     * When the Stripe keys are still placeholders the page says so instead of
     * showing broken checkout buttons.
     */
    public function index(): View
    {
        $user = request()->user();
        $venue = $user->venues()->first();

        return view('billing', [
            'user' => $user,
            'venue' => $venue,
            'cashierSubscription' => $user->subscription('default'),
            'subscription' => $venue?->currentSubscription(),
            'billingConfigured' => $this->billingConfigured(),
            'plans' => config('thirdplace.plans'),
            'graceDays' => (int) AppSetting::value('billing_grace_days', config('thirdplace.grace_days')),
        ]);
    }

    /**
     * Start Stripe Checkout for the Venue Featured plan.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing is not set up yet: put real Stripe keys and the Venue Featured price ID in .env.');
        }

        $venue = $request->user()->venues()->first();

        if (! $venue) {
            return redirect()->route('venue.claim')
                ->with('error', 'Claim a venue before subscribing.');
        }

        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:featured'],
        ]);

        try {
            return $request->user()
                ->newSubscription('default', config('thirdplace.plans')[$validated['plan']]['price'])
                ->checkout([
                    'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => route('checkout.cancel'),
                    'metadata' => [
                        'venue_id' => $venue->id,
                        'plan' => $validated['plan'],
                    ],
                ]);
        } catch (\Throwable $e) {
            logger.error('Third Place Commons Stripe checkout failed: '.$e->getMessage());

            return redirect()->route('billing')
                ->with('error', 'Stripe checkout could not start: '.$e->getMessage());
        }
    }

    /**
     * Stripe billing portal for payment methods, invoices, and plan changes.
     */
    public function portal(Request $request): RedirectResponse
    {
        try {
            return $request->user()->redirectToBillingPortal(route('billing'));
        } catch (\Throwable $e) {
            logger.error('Third Place Commons billing portal failed: '.$e->getMessage());

            return redirect()->route('billing')
                ->with('error', 'The billing portal is not available yet: '.$e->getMessage());
        }
    }

    /**
     * Cancel the Venue Featured subscription: status becomes canceled, the
     * featured badge goes away, and the weekly line is hidden (PRD billing).
     */
    public function cancel(Request $request): RedirectResponse
    {
        $user = $request->user();
        $venue = $user->venues()->first();

        if (! $venue) {
            return redirect()->route('billing')
                ->with('error', 'There is no venue to cancel a subscription for.');
        }

        $cashier = $user->subscription('default');

        if ($cashier) {
            try {
                $cashier->cancel();
            } catch (\Throwable $e) {
                logger.error('Third Place Commons Stripe cancel failed: '.$e->getMessage());

                return redirect()->route('billing')
                    ->with('error', 'Stripe could not cancel the subscription: '.$e->getMessage());
            }
        }

        foreach ($venue->subscriptions()->get() as $subscription) {
            $subscription->update(['status' => 'canceled']);

            foreach ($subscription->featuredListings()->get() as $listing) {
                $listing->update(['status' => 'inactive', 'ends_at' => now()]);
            }
        }

        foreach (Place::where('id', $venue->place_id)->get() as $place) {
            $place->update(['featured' => false, 'weekly_line' => null]);
        }

        return redirect()->route('billing')
            ->with('status', 'Venue Featured cancelled. The featured badge and weekly line are gone.');
    }

    /**
     * Stripe Checkout returns here after a successful payment.
     */
    public function checkoutSuccess(Request $request): View
    {
        $venue = request()->user()->venues()->first();

        return view('checkout.success', [
            'venue' => $venue,
            'subscription' => $venue?->currentSubscription(),
            'sessionId' => $request->query('session_id'),
        ]);
    }

    /**
     * Stripe Checkout returns here when the host backs out.
     */
    public function checkoutCancel(): View
    {
        return view('checkout.cancel');
    }

    /**
     * Billing is configured only when real Stripe keys are set. The
     * placeholders in .env.example must be replaced first.
     */
    protected function billingConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');
        $price = (string) config('thirdplace.plans.featured.price');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, 'your_')
            && ! str_contains($price, 'your_');
    }
}
