<?php

namespace App\Http\Controllers;

use App\Models\PackPurchase;
use App\Services\PackCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    /**
     * Billing page: plan status, the pack price, purchase/receipt history,
     * and the Stripe Checkout button. Stays honest when the Stripe keys are
     * still placeholders.
     */
    public function index(Request $request, PackCheckout $checkout): View
    {
        $user = $request->user();

        return view('billing', [
            'user' => $user,
            'purchases' => $user->packPurchases()->orderBy('id', 'desc')->get(),
            'billingConfigured' => $checkout->isConfigured(),
            'packPriceCents' => PackPurchase::PACK_PRICE_CENTS,
        ]);
    }

    /**
     * Buy the pack: record a pending purchase, then send the user to Stripe
     * Checkout. The webhook turns it into paid (or failed).
     */
    public function buy(Request $request, PackCheckout $checkout): RedirectResponse
    {
        $user = $request->user();

        if (! $checkout->isConfigured() || ! $checkout->priceId()) {
            return redirect()->route('billing')
                ->with('error', 'Stripe is not configured for this app yet. Set STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET and STRIPE_PRICE_PACK (the $19 pack Price ID) in .env, then buy the pack.');
        }

        $purchase = PackPurchase::create([
            'user_id' => $user->id,
            'amount_cents' => PackPurchase::PACK_PRICE_CENTS,
            'status' => PackPurchase::STATUS_PENDING,
        ]);

        $checkoutResult = $checkout->start($user);

        return $checkoutResult['redirect'];
    }

    /**
     * Stripe Checkout returns here after a successful payment.
     */
    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe confirms the pack unlock in a moment.');
    }

    /**
     * Stripe Checkout returns here when the user backs out.
     */
    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }
}
