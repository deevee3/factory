<?php

namespace App\Http\Controllers;

use App\Models\CareloopSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Cashier\Checkout;

class BillingController extends Controller
{
    /**
     * Billing page: plan status, subscribe, cancel, portal link. When Stripe
     * keys are still placeholders the page says so instead of showing
     * broken checkout buttons.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('billing', [
            'user' => $user,
            'subscription' => $user->subscription('default'),
            'plan' => CareloopSubscription::syncForUser($user),
            'billingConfigured' => $this->billingConfigured(),
            'plans' => config('factory.plans'),
        ]);
    }

    /**
     * Start Stripe Checkout: the Family Plan becomes a subscription, the
     * Setup Plan is a one-time payment.
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:family,setup'],
        ]);

        $user = $request->user();

        if (! $this->billingConfigured()) {
            return redirect()->route('billing')
                ->with('error', 'Billing isn\'t set up yet. Add real Stripe keys and Price IDs to .env before checkout can run.');
        }

        $success = route('checkout.success').'?session_id={CHECKOUT_SESSION_ID}';
        $cancel = route('checkout.cancel');

        if ($validated['plan'] === 'family') {
            CareloopSubscription::updateOrCreate(
                ['user_id' => $user->id],
                ['plan' => 'family', 'status' => 'pending', 'stripe_customer_id' => $user->stripe_id],
            );

            return $user
                ->newSubscription('default', config('services.stripe.price_family'))
                ->checkout([
                    'success_url' => $success,
                    'cancel_url' => $cancel,
                ]);
        }

        CareloopSubscription::updateOrCreate(
            ['user_id' => $user->id],
            ['plan' => 'setup', 'status' => 'pending', 'stripe_customer_id' => $user->stripe_id],
        );

        $checkout = Checkout::customer($user)->create(
            [config('services.stripe.price_setup') => 1],
            [
                'success_url' => $success,
                'cancel_url' => $cancel,
            ]
        );

        return $checkout->redirect();
    }

    public function portal(Request $request): RedirectResponse
    {
        return $request->user()->redirectToBillingPortal(route('billing'));
    }

    /**
     * Cancel at the end of the current billing period. Access continues until
     * the period ends, then paid features switch off.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription('default');

        if ($subscription) {
            $subscription->cancel();
        }

        CareloopSubscription::syncForUser($request->user());

        return redirect()->route('billing')
            ->with('status', 'Subscription cancelled. Access continues until the end of the billing period.');
    }

    public function checkoutSuccess(): RedirectResponse
    {
        CareloopSubscription::syncForUser(Auth::user());

        return redirect()->route('billing')
            ->with('status', 'Payment complete. Your plan is active.');
    }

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
        $family = (string) config('services.stripe.price_family');
        $setup = (string) config('services.stripe.price_setup');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, '<')
            && $family !== ''
            && ! str_contains($family, 'your_')
            && $setup !== ''
            && ! str_contains($setup, 'your_');
    }
}
