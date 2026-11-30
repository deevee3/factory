<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('billing', [
            'user' => $user,
            'profile' => $user->profile,
            'orders' => $user->orders,
            'plans' => StripeBilling::PLANS,
            'billingConfigured' => $billing->isConfigured(),
        ]);
    }

    /**
     * Buy: create a pending order and send the user to Stripe Checkout.
     */
    public function buy(Request $request, StripeBilling $billing): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'in:exit_plan,review'],
        ]);

        $plan = $validated['plan'];
        $user = $request->user();

        if (! $billing->isConfigured() || ! $billing->priceId($plan)) {
            return redirect()->route('billing')
                ->with('error', 'Stripe is not set up for this app yet. Set STRIPE_KEY, STRIPE_SECRET, and the plan Price IDs in .env, then buy again.');
        }

        $order = Order::create([
            'user_id' => $user->id,
            'plan' => $plan,
            'amount' => StripeBilling::PLANS[$plan]['amount'],
            'status' => 'pending',
        ]);

        return $this->startCheckout($user, $order, $billing);
    }

    /**
     * Retry: run Stripe Checkout again for a failed or abandoned order.
     */
    public function retry(Request $request, Order $order, StripeBilling $billing): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(404, 'That order is not yours.');
        }

        if ($order->status === 'paid') {
            return redirect()->route('billing')
                ->with('status', 'That order is already paid.');
        }

        if (! $billing->isConfigured() || ! $billing->priceId($order->plan)) {
            return redirect()->route('billing')
                ->with('error', 'Stripe is not set up for this app yet, so the retry could not start.');
        }

        $order->update(['status' => 'pending']);

        return $this->startCheckout($request->user(), $order, $billing);
    }

    public function checkoutSuccess(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Payment complete. Stripe will confirm the order.');
    }

    public function checkoutCancel(): RedirectResponse
    {
        return redirect()->route('billing')
            ->with('status', 'Checkout cancelled. No charge was made and the order stays pending.');
    }

    protected function startCheckout(User $user, Order $order, StripeBilling $billing): RedirectResponse
    {
        $checkout = $billing->startCheckout($user, $order);

        $order->update(['stripe_order_id' => $checkout['stripe_order_id']]);

        return $checkout['redirect'];
    }
}
