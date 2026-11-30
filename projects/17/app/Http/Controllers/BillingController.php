<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\PlanGrant;
use Laravel\Cashier\Checkout;

class BillingController extends Controller
{
    /**
     * Billing page: current plan, the plans on offer, next billing date, and
     * receipts. Stays honest when the Stripe keys are still placeholders.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $billingConfigured = $this->billingConfigured();
        $subscription = $user->subscription('default');

        return view('billing', [
            'user' => $user,
            'plan' => $user->plan(),
            'plans' => config('factory.plans'),
            'grants' => $user->planGrants()->latest()->get(),
            'subscription' => $subscription,
            'billingConfigured' => $billingConfigured,
            'invoices' => $billingConfigured && $subscription ? $this->receipts($subscription) : [],
        ]);
    }

    /**
     * Start checkout. Team Audit is a Stripe subscription; Audit Pilot is a
     * one-time Stripe payment.
     */
    public function subscribe(Request $request)
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:pilot,team'],
        ]);

        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', "Billing isn't set up yet. Add real Stripe keys and this app's Price IDs (STRIPE_PRICE_PILOT, STRIPE_PRICE_TEAM) to .env before checkout can run.");
        }

        $user = $request->user();
        $success = route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}';
        $cancel = route('checkout.cancel');

        if ($validated['plan'] === 'team') {
            return $user->newSubscription('default', config('services.stripe.price_team'))
                ->checkout([
                    'success_url' => $success,
                    'cancel_url' => $cancel,
                ]);
        }

        return Checkout::create($user, [
            'mode' => 'payment',
            'line_items' => [
                ['price' => config('services.stripe.price_pilot'), 'quantity' => 1],
            ],
            'metadata' => [
                'plan' => 'pilot',
                'user_id' => $user->id,
            ],
            'success_url' => $success,
            'cancel_url' => $cancel,
        ]);
    }

    /**
     * Send the user to the Stripe billing portal to manage payment methods,
     * invoices, and plan changes.
     */
    public function portal(Request $request): RedirectResponse
    {
        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current billing period. Team Audit access then
     * runs out on the day the period ends.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription('default');

        if ($subscription) {
            $subscription->cancel();

            PlanGrant::where('user_id', $request->user()->id)
                ->where('plan', 'team')
                ->where('status', 'active')
                ->update(['expires_at' => $subscription->ends_at]);
        }

        return redirect()->route('billing')
            ->with('status', 'Team Audit cancelled. Access continues until the end of the billing period.');
    }

    /**
     * Stripe Checkout returns here after a successful payment.
     */
    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Your plan will be active as soon as Stripe confirms it.');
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
     * Receipts from Stripe. This is a display-only extra: if Stripe is
     * unreachable the billing page still shows the plan and status.
     */
    protected function receipts($subscription): array
    {
        try {
            return collect($subscription->invoices())->map(fn ($invoice) => [
                'number' => $invoice->number,
                'amount' => ($invoice->amount ?? 0) / 100,
                'date' => isset($invoice->created) ? date('Y-m-d', $invoice->created) : null,
                'pdf' => $invoice->invoice_pdf,
            ])->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Billing is configured only when real Stripe keys and Price IDs are set.
     * The placeholders in .env.example must be replaced first.
     */
    protected function billingConfigured(): bool
    {
        foreach (['services.stripe.key', 'services.stripe.secret', 'services.stripe.price_pilot', 'services.stripe.price_team'] as $key) {
            $value = (string) config($key);

            if ($value === '' || str_contains($value, 'your_') || str_contains($value, '<redacted>')) {
                return false;
            }
        }

        return true;
    }
}
