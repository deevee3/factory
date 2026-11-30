<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\Order;
use App\Models\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Stripe\StripeClient;

class BillingController extends Controller
{
    /**
     * Billing: every Stripe order this buyer has, its status, the refund
     * status, and which license each paid order unlocked.
     */
    public function index(): View
    {
        $user = request()->user();

        return view('billing', [
            'user' => $user,
            'orders' => $user->orders()->with('product')->get(),
            'licenses' => $user->licenses()->with('product')->get(),
            'pilotSignups' => $user->pilotSignups,
            'stripeConfigured' => $this->stripeConfigured(),
            'trustLabel' => Rule::value('trust', config('ownpack.trust_label')),
        ]);
    }

    /**
     * Ask Stripe for a refund on a one-time purchase. There is no
     * subscription to cancel: a refund is the cancellation, and it revokes
     * the license straight away.
     */
    public function refund(Request $request): RedirectResponse
    {
        $order = Order::where('user_id', $request->user()->id)
            ->where('id', (int) $request->input('order_id'))
            ->first();

        if (! $order || $order->status !== 'paid' || ! $order->stripe_payment_intent_id) {
            return redirect()->route('billing.index')
                ->with('error', 'There is no paid order to refund.');
        }

        if (! $this->stripeConfigured()) {
            return redirect()->route('billing.index')
                ->with('error', 'Stripe is not configured for OwnPack yet, so the refund could not be issued. Set STRIPE_SECRET in .env.');
        }

        try {
            (new StripeClient(config('services.stripe.secret')))->refunds->create([
                'payment_intent' => $order->stripe_payment_intent_id,
            ]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            return redirect()->route('billing.index')
                ->with('error', 'Stripe could not issue the refund: '.$e->getMessage());
        }

        $order->status = 'refunded';
        $order->save();

        $license = License::where('user_id', $order->user_id)
            ->where('product_id', $order->product_id)
            ->first();

        if ($license) {
            $license->revoke();
        }

        return redirect()->route('billing.index')
            ->with('status', 'Refunded '.number_format($order->amount_cents / 100, 2).'. The license for '.$order->product->name.' is revoked and its download link no longer works.');
    }

    private function stripeConfigured(): bool
    {
        $key = (string) config('services.stripe.key');
        $secret = (string) config('services.stripe.secret');

        return $key !== ''
            && $secret !== ''
            && ! str_contains($key, 'your_')
            && ! str_contains($secret, 'your_');
    }
}
