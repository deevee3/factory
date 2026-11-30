<?php

namespace App\Http\Controllers;

use App\Models\AppSubscription;
use App\Models\BillingPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Stripe\StripeClient;

class BillingController extends Controller
{
    /**
     * Billing page: plan list, current plan, checkout and cancel actions.
     * When Stripe keys are still placeholders, the page says so instead of
     * showing broken checkout buttons.
     */
    public function index(): View
    {
        $user = Auth::user();
        $subscription = AppSubscription::where('user_id', $user->id)->latest('id')->first();

        return view('billing', [
            'user' => $user,
            'plans' => BillingPlan::where('active', true)->orderBy('price_cents')->get(),
            'subscription' => $subscription,
            'billingConfigured' => $this->billingConfigured(),
            'invoiceUrl' => $this->invoiceUrl($subscription?->stripe_payment_id),
        ]);
    }

    /**
     * Start a one-time Stripe Checkout for the selected plan
     * (Template $49, Build $299 — both one-time purchases per the PRD).
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'integer'],
        ]);

        $plan = BillingPlan::where('active', true)->find($validated['plan']);

        if (! $plan) {
            return redirect()->route('billing')->with('error', 'That plan does not exist.');
        }

        if ($plan->price_cents === 0) {
            return redirect()->route('billing')->with('status', 'The Free plan needs no payment.');
        }

        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing is not configured yet. Set STRIPE_KEY, STRIPE_SECRET, and the plan Price IDs in .env before checkout can run.');
        }

        if (! $plan->stripe_price_id || str_contains($plan->stripe_price_id, 'your_')) {
            return redirect()->route('billing')
                ->with('error', 'The '.$plan->name.' plan has no Stripe Price ID yet. Add '.$plan->name.' to Stripe and set its Price ID in .env.');
        }

        $stripe = new StripeClient(config('services.stripe.secret'));

        $session = $stripe->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => [
                ['price' => $plan->stripe_price_id, 'quantity' => 1],
            ],
            'metadata' => [
                'app' => config('factory.slug'),
                'user_id' => $request->user()->id,
                'plan_id' => $plan->id,
            ],
            'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('billing'),
        ]);

        return redirect($session->url);
    }

    /**
     * Send the user to the Stripe billing portal to manage payment
     * methods, invoices, and plan changes.
     */
    public function portal(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing is not configured yet.');
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel: mark this app's plan cancelled and cancel the Stripe
     * subscription too, if there is one. Published pages stay available.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $subscription = AppSubscription::where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if ($subscription) {
            $subscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
        }

        if ($this->billingConfigured() && $request->user()->subscription('default')) {
            $request->user()->subscription('default')->cancel();
        }

        $request->user()->settings()->update(['billing_status' => 'cancelled']);

        return redirect()->route('billing')
            ->with('status', 'Plan cancelled. Your published pages stay available.');
    }

    /**
     * Stripe Checkout returns here after a successful payment. The
     * webhook is what records the plan; this only confirms the redirect.
     */
    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Your plan activates when Stripe confirms the payment.');
    }

    /**
     * Stripe Checkout returns here when the user backs out.
     */
    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }

    /**
     * Stripe Dashboard link for the invoice or payment recorded by the
     * webhook: in_ ids are invoices, pi_ ids are payments.
     */
    protected function invoiceUrl(?string $paymentId): ?string
    {
        if (! $paymentId) {
            return null;
        }

        $test = str_contains((string) config('services.stripe.key'), 'pk_test') ? '/test' : '';
        $kind = str_starts_with($paymentId, 'in_') ? 'invoices' : 'payments';

        return 'https://dashboard.stripe.com'.$test.'/'.$kind.'/'.$paymentId;
    }

    /**
     * Billing is configured only when real Stripe keys are set. The
     * placeholders in .env.example must be replaced first.
     */
    protected function billingConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, 'your_');
    }
}
