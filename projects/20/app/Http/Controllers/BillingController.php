<?php

namespace App\Http\Controllers;

use App\Models\LearningSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Cashier\Checkout;

class BillingController extends Controller
{
    /**
     * Billing page: SprintLoop's two plans, the app's own billing state,
     * and the Stripe portal link. When Stripe keys are still placeholders,
     * the page says so instead of showing broken checkout buttons.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('billing', [
            'user' => $user,
            'plans' => config('factory.plans'),
            'records' => $user->billingRecords()->latest()->get(),
            'pastDue' => $user->billingRecords()->where('status', 'past_due')->exists(),
            'cashierSubscription' => $user->subscription('default'),
            'billingConfigured' => $this->billingConfigured(),
        ]);
    }

    /**
     * Start checkout. Sprint Pass is a one-time Stripe Checkout payment;
     * Sprint Membership is a recurring Stripe subscription.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:sprint_pass,membership'],
        ]);

        $plan = config('factory.plans.'.$validated['plan']);
        $priceId = $plan['price_id'] ?? null;

        if (! $this->billingConfigured() || ! $priceId || str_contains($priceId, 'your_')) {
            return redirect()->route('billing')
                ->with('error', 'Checkout is not configured yet. Set STRIPE_KEY, STRIPE_SECRET, and the SprintLoop Price IDs in .env.');
        }

        $user = $request->user();

        if ($plan['recurring']) {
            return $user->newSubscription('default', $priceId)
                ->checkout([
                    'success_url' => route('checkout.success').'?plan=membership&session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => route('checkout.cancel'),
                ]);
        }

        return Checkout::customer($user)->create(
            [$priceId => 1],
            [
                'success_url' => route('checkout.success').'?plan=sprint_pass&session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.cancel'),
            ],
        );
    }

    /**
     * Send the user to the Stripe billing portal to manage payment
     * methods, invoices, and plan changes (also the retry path after a
     * failed payment).
     */
    public function portal(Request $request): RedirectResponse
    {
        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing is not configured yet, so there is no Stripe portal to open.');
        }

        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current billing period. Access continues
     * until the period ends; new reviews stop.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $user = $request->user();
        $subscription = $user->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }

        LearningSubscription::updateOrCreate(
            ['user_id' => $user->id, 'plan' => 'membership'],
            ['status' => 'cancelled'],
        );

        $user->subscription_status = 'cancelled';
        $user->plan = 'free';
        $user->save();

        return redirect()->route('billing')
            ->with('status', 'Membership cancelled. Your artifacts and history stay in your account.');
    }

    /**
     * Stripe Checkout returns here after a successful payment. The app's
     * own billing record is written immediately; the webhook keeps it
     * in sync from then on.
     */
    public function checkoutSuccess(Request $request): RedirectResponse
    {
        $user = $request->user();
        $plan = $request->query('plan', 'membership');

        LearningSubscription::updateOrCreate(
            ['user_id' => $user->id, 'plan' => $plan],
            [
                'stripe_customer_id' => $user->stripe_id,
                'status' => 'active',
                'current_period_end' => null,
            ],
        );

        $user->plan = $plan;
        $user->subscription_status = 'active';
        $user->save();

        $planName = (string) config('factory.plans.'.$plan.'.name', 'plan');

        return redirect()->route('billing')
            ->with('status', 'Payment complete. Your '.$planName.' is active.');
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
