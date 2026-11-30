<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Billing page: the plans, the Stripe membership status, the artifact
 * purchase history, and the retry/manage actions. Checkout stays off while
 * the Stripe keys in .env are still placeholders.
 */
class BillingController extends Controller
{
    public function index(StripeBilling $billing): View
    {
        $user = Auth::user();

        return view('billing', [
            'user' => $user,
            'billingConfigured' => $billing->isConfigured(),
            'subscription' => $user->subscription('default'),
            'membership' => Membership::where('user_id', $user->id)
                ->orderByDesc('updated_at')
                ->first(),
            'orders' => $user->orders()->orderByDesc('created_at')->get(),
            'plans' => [
                Membership::PLAN_FREE => StripeBilling::PLAN_FREE,
                Membership::PLAN_PRO => StripeBilling::PLAN_PRO,
            ],
        ]);
    }

    public function subscribe(Request $request, StripeBilling $billing): RedirectResponse
    {
        $request->validate([
            'plan' => ['required', 'string', 'in:'.Membership::PLAN_PRO],
        ]);

        if (! $billing->isConfigured()) {
            return redirect()->route('billing')->with(
                'error',
                'Stripe is not configured for Handmark yet. Set STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET and STRIPE_PRICE_PRO_COLLECTOR in .env, then subscribe.'
            );
        }

        Membership::updateOrCreate(
            ['user_id' => $request->user()->id],
            ['plan' => Membership::PLAN_PRO, 'status' => Membership::STATUS_PENDING]
        );

        return $billing->startMembership($request->user());
    }

    public function portal(Request $request, StripeBilling $billing): RedirectResponse
    {
        if (! $billing->isConfigured()) {
            return redirect()->route('billing')->with('error', 'Stripe is not configured for Handmark yet.');
        }

        return $billing->portal($request->user());
    }

    public function cancel(Request $request, StripeBilling $billing): RedirectResponse
    {
        if (! $billing->isConfigured()) {
            return redirect()->route('billing')->with('error', 'Stripe is not configured for Handmark yet.');
        }

        $billing->cancelMembership($request->user());

        Membership::updateOrCreate(
            ['user_id' => $request->user()->id],
            ['plan' => Membership::PLAN_FREE, 'status' => Membership::STATUS_CANCELED]
        );

        return redirect()->route('billing')
            ->with('status', 'Membership cancelled. The Pro Collector features close when the current period ends.');
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout complete. Stripe confirms the membership in the webhook.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }
}
