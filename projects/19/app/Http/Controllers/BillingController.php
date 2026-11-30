<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use App\Models\Payment;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(protected StripeBilling $billing)
    {
    }

    /**
     * Billing page: the plans, the account's subscription status, and the
     * deliverables this account can pay for. Stays honest when the Stripe keys
     * in env are still placeholders.
     */
    public function index(): View
    {
        $user = Auth::user();

        $deliverables = Deliverable::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('billing', [
            'user' => $user,
            'subscription' => $user->subscription('default'),
            'billingConfigured' => $this->billing->isConfigured(),
            'plans' => config('theme.plans'),
            'deliverables' => $deliverables,
            'payments' => Payment::whereIn('deliverable_id', $deliverables->pluck('id'))
                ->orderBy('created_at', 'desc')
                ->get(),
        ]);
    }

    /**
     * Subscribe to a plan through Stripe Checkout.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:standard,premium'],
        ]);

        if (! $this->billing->isConfigured() || ! $this->billing->priceId($validated['plan'])) {
            return redirect()->route('billing')
                ->with('error', 'Billing isn\'t set up yet. Set STRIPE_SECRET, STRIPE_KEY and STRIPE_PRICE_'.strtoupper($validated['plan']).' in .env (see .env.example) to start a review subscription.');
        }

        return $this->billing->checkout(
            $request->user(),
            $validated['plan'],
            route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            route('billing'),
        );
    }

    /**
     * Stripe billing portal: manage payment methods, invoices, and plan
     * changes.
     */
    public function portal(Request $request): RedirectResponse
    {
        if (! $this->billing->isConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing isn\'t set up yet, so there is no Stripe portal to open.');
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current billing period. Future review
     * entitlements end; completed reviews stay.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Completed reviews stay; unpaid deliverables go back to draft.');
    }

    /**
     * Payment history: every Stripe payment this account's deliverables have,
     * with a retry for failed ones.
     */
    public function history(): View
    {
        $user = Auth::user();
        $deliverables = Deliverable::where('user_id', $user->id)->get();

        return view('payments', [
            'payments' => Payment::whereIn('deliverable_id', $deliverables->pluck('id'))
                ->orderBy('created_at', 'desc')
                ->get(),
            'deliverables' => $deliverables,
            'billingConfigured' => $this->billing->isConfigured(),
        ]);
    }

    /**
     * Retry a failed payment: opens Stripe Checkout again for the same plan.
     */
    public function retryPayment(Request $request, Payment $payment): RedirectResponse
    {
        $deliverable = $payment->deliverable;

        if (! $deliverable || $deliverable->user_id !== Auth::id()) {
            return redirect()->route('payments.history')
                ->with('error', 'That payment does not belong to your account.');
        }

        if (! $this->billing->isConfigured() || ! $this->billing->priceId($payment->plan)) {
            return redirect()->route('payments.history')
                ->with('error', 'Stripe is not configured yet, so the retry could not open Checkout.');
        }

        $payment->update(['status' => 'pending']);
        $deliverable->update(['paid_status' => 'pending']);
        $deliverable->recordEvent('payment_retry', Auth::id(), 'Retry of '.$payment->plan.' payment');

        return $this->billing->checkout(
            Auth::user(),
            $payment->plan,
            route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            route('payments.history'),
        );
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe will confirm the review entitlement in the webhook.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }
}
