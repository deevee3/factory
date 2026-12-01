<?php

namespace App\Http\Controllers;

use App\Models\PlanLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Stripe billing (PRD Billing).
 *
 * AdLoop sells four plans through its own Stripe products/prices. The free
 * proof-only pilot has no Stripe price: it is a pilot flag on the account, and
 * nothing is charged until a paid plan is subscribed.
 */
class BillingController extends Controller
{
    /**
     * plan => [label, price, cadence, env var holding this app's Stripe price id]
     */
    private const PLANS = [
        'free' => ['Free proof-only pilot', '$0', 'pilot', null],
        'starter' => ['Starter', '$500', 'per week', 'STRIPE_PRICE_STARTER'],
        'full' => ['Full', '$1,500', 'per week', 'STRIPE_PRICE_FULL'],
        'sprint' => ['4-week sprint', '$2,520', 'flat', 'STRIPE_PRICE_SPRINT'],
    ];

    public function index(): View
    {
        $user = Auth::user();

        $plans = [];

        foreach (self::PLANS as $plan => [$label, $price, $cadence, $envVar]) {
            $limits = PlanLimit::forPlan($plan);

            $plans[] = [
                'key' => $plan,
                'label' => $label,
                'price' => $price,
                'cadence' => $cadence,
                'max_variations' => $limits->max_variations,
                'max_ad_accounts' => $limits->max_ad_accounts,
                'max_weekly_packs' => $limits->max_weekly_packs,
                'price_configured' => $envVar !== null && (string) config('services.stripe.'.strtolower($envVar)) !== '',
            ];
        }

        return view('billing', [
            'user' => $user,
            'subscription' => $user->subscription('default'),
            'billingConfigured' => $this->billingConfigured(),
            'plans' => $plans,
        ]);
    }

    /**
     * Start a subscription through Stripe Checkout using this app's price.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:starter,full,sprint'],
        ]);

        [, , , $envVar] = self::PLANS[$validated['plan']];
        $priceId = config('services.'.$strtolower($envVar));

        if (! $priceId || str_contains((string) $priceId, 'your_')) {
            return redirect()->route('billing')
                ->with('error', 'AdLoop\'s Stripe price for the '.$validated['plan'].' plan is not set yet. Create the product in Stripe and put its Price ID in '.$envVar.' in .env.');
        }

        return $request->user()
            ->newSubscription('default', $priceId)
            ->checkout([
                'success_url' => route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.cancel'),
            ]);
    }

    /**
     * Stripe billing portal: payment methods, invoices, plan changes, retries.
     */
    public function portal(Request $request): RedirectResponse
    {
        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current billing period. Saved packs stay
     * viewable and exportable; limits drop to the free tier when the period
     * ends (PRD Billing).
     */
    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Access continues until the end of the billing period, then limits drop to free.');
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Your subscription is active.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made.');
    }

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
