<?php

namespace App\Http\Controllers;

use App\Models\FeaturedListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ListingController extends Controller
{
    /**
     * The business listing form.
     */
    public function show(): View
    {
        return view('listing', [
            'user' => request()->user(),
            'listing' => FeaturedListing::where('status', 'draft')
                ->where('stripe_subscription_id', null)
                ->latest()
                ->first(),
        ]);
    }

    /**
     * Create the draft featured listing, then open Stripe Checkout for the
     * $25/mo Business Featured Listing subscription. The webhook turns the
     * draft into an active listing once the payment succeeds.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'neighborhood' => ['required', 'string', 'max:255'],
            'action_text' => ['required', 'string', 'max:1000'],
            'proof_type' => ['required', 'in:timestamp,note,photo'],
            'nearby_place' => ['nullable', 'string', 'max:255'],
            'promo_code' => ['nullable', 'string', 'max:64'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $listing = FeaturedListing::create([
            ...$validated,
            'status' => 'draft',
        ]);

        if (! $this->billingConfigured()) {
            return redirect()->route('listing')
                ->with('error', 'Billing isn\'t set up yet: Stripe keys are placeholders, so the listing was saved as a draft. Put this app\'s Stripe secret key and the Business Featured Listing price ID in .env, then pay and feature.');
        }

        return $request->user()
            ->newSubscription('default', config('services.stripe.price_business_listing'))
            ->withMetadata(['listing_id' => $listing->id])
            ->checkout([
                'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.cancel'),
            ]);
    }
}
