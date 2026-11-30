<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\FeaturedListing;
use App\Models\Item;
use App\Services\LocalOnlyRule;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing/account: current plan, each listing's Stripe status, Subscribe,
     * Cancel, and invoice history. Placeholder keys keep checkout off and the
     * page names exactly what is missing instead of showing dead buttons.
     */
    public function index(Request $request, StripeBilling $billing, LocalOnlyRule $rule): View
    {
        $user = $request->user();

        $listings = FeaturedListing::whereIn('business_id', $user->businesses()->pluck('id'))
            ->with('item')
            ->orderBy('created_at', 'desc')
            ->get();

        $invoices = [];

        if ($billing->isConfigured()) {
            try {
                $invoices = $user->invoices()->all();
            } catch (\Throwable $e) {
                $invoices = [];
            }
        }

        return view('billing', [
            'user' => $user,
            'listings' => $listings,
            'billingConfigured' => $billing->isConfigured(),
            'priceLabel' => StripeBilling::FEATURED_LISTING_PRICE,
            'invoices' => $invoices,
            'items' => $rule->visibleItems(),
        ]);
    }

    /**
     * Subscribe: create the business record and the featured listing row, then
     * start a Stripe Checkout subscription for that one listing ($25/mo).
     * Featured placement is granted by the Stripe webhook, not here.
     */
    public function subscribe(Request $request, StripeBilling $billing): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'integer'],
        ]);

        $item = Item::find($validated['item_id']);

        if (! $item) {
            return redirect()->route('billing')
                ->with('error', 'There is no listing with that id to feature.');
        }

        if (! $billing->isConfigured() || ! $billing->featuredPriceId()) {
            return redirect()->route('billing')
                ->with('error', 'Stripe is not configured for this app yet. Set STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET and STRIPE_PRICE_FEATURED_LISTING in .env, then subscribe.');
        }

        $user = $request->user();

        $business = Business::firstOrCreate(
            ['user_id' => $user->id],
            ['name' => $item->name, 'contact_email' => $user->email, 'status' => 'free'],
        );

        $listing = FeaturedListing::firstOrCreate(
            ['item_id' => $item->id, 'business_id' => $business->id],
            ['status' => 'pending', 'featured_story' => $item->featured_story],
        );

        $checkout = $billing->startSubscription($user, $listing);

        return $checkout['redirect'];
    }

    /**
     * Cancel: Stripe cancels at the end of the current period, and the
     * featured badge stays until that date. Stripe's webhook clears it when
     * the period actually ends.
     */
    public function cancel(Request $request, StripeBilling $billing): RedirectResponse
    {
        $validated = $request->validate([
            'listing_id' => ['required', 'integer'],
        ]);

        $listing = FeaturedListing::find($validated['listing_id']);

        if (! $listing || $listing->business->user_id !== $request->user()->id) {
            return redirect()->route('billing')
                ->with('error', 'That featured listing is not yours.');
        }

        $endsAt = $billing->cancel($request->user(), $listing);

        if ($endsAt) {
            $listing->update([
                'status' => 'cancelled_at_period_end',
                'featured_until' => $endsAt,
            ]);
            // The placement stays until the paid period ends; Stripe's webhook
            // clears it when the subscription is actually cancelled.
            $listing->item->update(['is_featured' => true, 'featured_until' => $endsAt]);

            return redirect()->route('billing')
                ->with('status', 'Subscription cancelled. "'.$listing->item->name.'" stays featured until '.$endsAt->toDateString().', then the badge is removed.');
        }

        $listing->update(['status' => 'cancelled']);
        $listing->item->update(['is_featured' => false]);

        return redirect()->route('billing')
            ->with('status', 'No active Stripe subscription was found for that listing, so the featured badge is removed now.');
    }

    public function portal(Request $request): RedirectResponse
    {
        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe will confirm the featured listing.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }
}
