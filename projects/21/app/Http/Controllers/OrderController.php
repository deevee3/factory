<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Order confirmation and the printable provenance packet. Only the buyer
 * opens their own order; the packet is rendered from stored rows, never from
 * hard-coded text.
 */
class OrderController extends Controller
{
    public function show(Order $order): View
    {
        $this->authorizeBuyer($order);

        return view('orders.show', [
            'order' => $order,
            'artifact' => $order->artifact,
            'signals' => $order->artifact?->signals,
            'score' => $order->artifact?->score(),
            'certificate' => $order->certificate()->first(),
        ]);
    }

    /**
     * Downloadable/printable provenance packet: the stored artifact fields,
     * signals, score, badge, creator story and certificate as one HTML page.
     */
    public function packet(Order $order): View
    {
        $this->authorizeBuyer($order);

        return view('orders.packet', [
            'order' => $order,
            'artifact' => $order->artifact,
            'creator' => $order->artifact?->creator,
            'signals' => $order->artifact?->signals,
            'score' => $order->artifact?->score(),
            'certificate' => $order->certificate()->first(),
        ]);
    }

    /**
     * Retry a failed purchase: same artifact, same price, new Stripe Checkout.
     */
    public function retry(Order $order, StripeBilling $billing): RedirectResponse
    {
        $this->authorizeBuyer($order);

        if (! $billing->isConfigured()) {
            return redirect()
                ->route('billing')
                ->with('error', 'Stripe is not configured for Handmark yet, so the retry cannot start.');
        }

        if (! $order->artifact) {
            return redirect()
                ->route('orders.show', $order)
                ->with('error', 'That artifact is no longer listed, so it cannot be bought again.');
        }

        $order->update([
            'status' => Order::STATUS_PENDING,
            'stripe_payment_intent_id' => null,
        ]);

        return $billing->startArtifactPurchase(Auth::user(), $order->artifact, $order);
    }

    protected function authorizeBuyer(Order $order): void
    {
        if ($order->buyer_id !== Auth::id()) {
            abort(403, 'This order belongs to another account.');
        }
    }
}
