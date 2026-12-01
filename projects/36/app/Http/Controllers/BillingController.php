<?php

namespace App\Http\Controllers;

use App\Models\PlanAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Stripe\StripeClient;

class BillingController extends Controller
{
    /**
     * Billing page: free, $99 one-time full plan, $29/mo monthly check-in,
     * current plan status, checkout buttons, cancel, and failed-payment state.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('billing', [
            'user' => $user,
            'plans' => config('second_act.plans'),
            'access' => PlanAccess::forUser($user->id),
            'subscription' => $user->subscription('default'),
            'stripeConfigured' => $this->stripeConfigured(),
            'graceDays' => config('second_act.grace_days'),
            'webhookUrl' => config('app.url').config('second_act.webhook_path'),
        ]);
    }

    /**
     * Start checkout. The full plan is a one-time Stripe Checkout payment;
     * the check-in plan is a Cashier subscription.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:full_plan,monthly'],
        ]);

        $plan = config('second_act.plans')[$validated['plan']];
        $price = (string) config('services.stripe.'.$plan['stripe_price_key']);

        if (! $this->stripeConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Stripe is not configured yet. Set STRIPE_SECRET and STRIPE_KEY in .env to take payments.');
        }

        if ($price === '' || str_contains($price, 'your_')) {
            return redirect()->route('billing')
                ->with('error', 'No Stripe Price ID for the '.$plan['label'].' plan yet. Create the "'
                    .$plan['stripe_product'].'" product in Stripe and set '
                    .strtoupper(str_replace('services.stripe.', '', 'services.stripe.'.$plan['stripe_price_key']))
                    .' in .env.');
        }

        if ($validated['plan'] === 'full_plan') {
            try {
                $session = (new StripeClient(config('services.stripe.secret')))->checkout->sessions->create([
                    'mode' => 'payment',
                    'line_items' => [['price' => $price, 'quantity' => 1]],
                    'metadata' => [
                        'plan' => 'full_plan',
                        'app' => config('theme.name'),
                        'user_id' => (string) Auth::id(),
                    ],
                    'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => route('billing'),
                ]);

                return redirect($session->url);
            } catch (\Stripe\Exception\ApiErrorException $e) {
                return redirect()->route('billing')
                    ->with('error', 'Stripe could not create the checkout session: '.$e->getMessage());
            }
        }

        try {
            return $request->user()
                ->newSubscription('default', $price)
                ->checkout([
                    'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => route('billing'),
                    'metadata' => ['plan' => 'monthly', 'user_id' => (string) Auth::id()],
                ]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return redirect()->route('billing')
                ->with('error', 'Stripe could not start the subscription: '.$e->getMessage());
        }
    }

    public function portal(Request $request): RedirectResponse
    {
        if (! $request->user()->subscription('default')) {
            return redirect()->route('billing')
                ->with('error', 'There is no subscription to manage yet.');
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel the monthly check-in. A previously bought one-time full plan
     * stays unlocked (PRD Billing).
     */
    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription('default');

        if (! $subscription) {
            return redirect()->route('billing')
                ->with('error', 'No monthly subscription to cancel.');
        }

        $subscription->cancel();
        PlanAccess::markCanceled($request->user()->id, $subscription->ends_at?->toIso8601String());

        return redirect()->route('billing')
            ->with('status', 'Monthly check-in cancelled. Your one-time full plan (if you have one) stays unlocked.');
    }

    /**
     * Stripe Checkout returns here. Stripe is the source of truth: access is
     * granted only when the session reports payment_status = paid. The webhook
     * at /webhooks/stripe/second-act records the same event.
     */
    public function checkoutSuccess(Request $request): RedirectResponse
    {
        $sessionId = (string) $request->query('session_id', '');
        $user = $request->user();

        if (! $sessionId || ! $this->stripeConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Checkout finished, but Stripe could not be reached to confirm the payment.');
        }

        try {
            $session = (new StripeClient(config('services.stripe.secret')))->checkout->sessions->retrieve($sessionId);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return redirect()->route('billing')
                ->with('error', 'Could not confirm the payment with Stripe: '.$e->getMessage());
        }

        if ($session->payment_status !== 'paid') {
            return redirect()->route('billing')
                ->with('error', 'Stripe reports this payment as '.$session->payment_status.'; the plan is not unlocked yet.');
        }

        $plan = $session->metadata['plan'] ?? 'full_plan';
        $planConfig = config('second_act.plans')[$plan];

        PlanAccess::grant(
            $user->id,
            $plan,
            config('services.stripe.'.$planConfig['stripe_product_key']),
            config('services.stripe.'.$planConfig['stripe_price_key']),
            is_string($session->subscription ?? null) ? $session->subscription : null
        );

        return redirect()->route('billing')
            ->with('status', 'Payment confirmed. Your '.config('second_act.plans')[$plan]['label'].' is unlocked.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('error', 'Checkout cancelled. Nothing was charged.');
    }

    protected function stripeConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== '' && $secret !== ''
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, 'your_');
    }
}
